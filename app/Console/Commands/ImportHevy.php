<?php

namespace App\Console\Commands;

use App\Models\Exercise;
use App\Models\Workout;
use App\Models\WorkoutSession;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportHevy extends Command
{
    protected $signature = 'hevy:import
        {file? : The CSV exported from Hevy; storage/app/private/hevy.csv by default}
        {--dry-run : Show what would be imported without saving anything}';

    protected $description = 'Import finished workouts from a Hevy export, skipping those already imported';

    private const COLUMNS = ['title', 'start_time', 'end_time', 'exercise_title', 'set_type', 'weight_kg', 'reps'];

    /** @var array<string, int> reason => number of sets */
    private array $skippedSets = [];

    public function handle(): int
    {
        try {
            $workouts = $this->read($this->argument('file') ?? storage_path('app/private/hevy.csv'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $known = WorkoutSession::pluck('started_at')->mapWithKeys(fn (Carbon $at) => [$at->getTimestamp() => true]);
        $new = array_filter($workouts, fn (array $workout) => ! $known->has($workout['start']->getTimestamp()));
        $empty = array_filter($new, fn (array $workout) => $workout['exercises'] === []);
        $new = array_diff_key($new, $empty);
        usort($new, fn (array $a, array $b) => $a['start'] <=> $b['start']);

        // Hevy name => our name, for everything about to be imported.
        $names = [];
        $sets = [];
        foreach ($new as $workout) {
            foreach ($workout['exercises'] as $hevyName => $exerciseSets) {
                $names[$hevyName] = config('hevy.exercises')[$hevyName] ?? $hevyName;
                $sets[$hevyName] = ($sets[$hevyName] ?? 0) + count($exerciseSets);
            }
        }
        ksort($names);

        $existing = Exercise::available()->get()->keyBy(fn (Exercise $exercise) => mb_strtolower($exercise->name));
        $unknown = array_filter($names, fn (string $name) => ! $existing->has(mb_strtolower($name)) && ! isset(config('hevy.new')[$name]));
        if ($unknown) {
            $this->error('Nothing was imported. Add these exercises to config/hevy.php first:');
            foreach (array_keys($unknown) as $hevyName) {
                $this->line("  {$hevyName}");
            }

            return self::FAILURE;
        }

        if ($names) {
            $this->table(['Hevy', 'Here', 'Sets'], array_map(fn (string $hevyName, string $name) => [
                $hevyName,
                $name.($existing->has(mb_strtolower($name)) ? '' : ' (new)'),
                $sets[$hevyName],
            ], array_keys($names), $names));
        }
        foreach ($this->skippedSets as $reason => $count) {
            $this->line("Sets left out, {$reason}: {$count}");
        }
        $this->line('Workouts already imported: '.(count($workouts) - count($new) - count($empty)));
        if ($empty) {
            $this->line('Workouts left out, no sets to import: '.count($empty));
        }

        $total = count($new).' workouts with '.array_sum($sets).' sets';
        if ($this->option('dry-run')) {
            $this->info("Would import {$total}. Nothing was saved.");

            return self::SUCCESS;
        }

        if ($new) {
            DB::transaction(fn () => $this->save($new, $names, $existing->map->id->all()));
        }
        $this->info("Imported {$total}.");

        return self::SUCCESS;
    }

    /**
     * Groups the rows by workout, leaving out warm-ups and timed sets.
     *
     * @return array<string, array{title: string, start: Carbon, end: Carbon, exercises: array<string, list<array{weight: ?float, reps: int}>>}>
     */
    private function read(string $path): array
    {
        $handle = is_file($path) ? fopen($path, 'r') : false;
        if (! $handle) {
            throw new RuntimeException("Can't read {$path}.");
        }

        try {
            $header = fgetcsv($handle, escape: '') ?: [];
            $header = array_map(fn (?string $column) => trim((string) $column, "\u{FEFF}\" "), $header);
            if ($missing = array_diff(self::COLUMNS, $header)) {
                throw new RuntimeException('This is not a Hevy export in kg. Missing columns: '.implode(', ', $missing).'.');
            }

            $workouts = [];
            for ($number = 2; ($values = fgetcsv($handle, escape: '')) !== false; $number++) {
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($header)) {
                    throw new RuntimeException("Row {$number} has the wrong number of columns.");
                }
                $row = array_combine($header, $values);

                $key = $row['start_time'];
                $workouts[$key] ??= [
                    'title' => $row['title'],
                    'start' => $this->time($row['start_time'], $number),
                    'end' => $this->time($row['end_time'], $number),
                    'exercises' => [],
                ];

                $reason = match (true) {
                    $row['set_type'] === 'warmup' => 'warm-up',
                    $row['reps'] === '' || $row['reps'] === '0' => 'no reps',
                    default => null,
                };
                if ($reason) {
                    $this->skippedSets[$reason] = ($this->skippedSets[$reason] ?? 0) + 1;

                    continue;
                }
                if (! ctype_digit($row['reps']) || ($row['weight_kg'] !== '' && ! is_numeric($row['weight_kg']))) {
                    throw new RuntimeException("Row {$number} has an invalid weight or number of reps.");
                }

                $weight = round((float) $row['weight_kg'], 2);
                $workouts[$key]['exercises'][$row['exercise_title']][] = [
                    'weight' => $weight > 0 ? $weight : null,
                    'reps' => (int) $row['reps'],
                ];
            }
        } finally {
            fclose($handle);
        }

        return $workouts;
    }

    private function time(string $value, int $row): Carbon
    {
        if (! Carbon::hasFormat($value, 'j M Y, H:i')) {
            throw new RuntimeException("Row {$row} has an unknown date: {$value}");
        }

        return Carbon::createFromFormat('!j M Y, H:i', $value, config('hevy.timezone'))->utc();
    }

    /**
     * @param  list<array{title: string, start: Carbon, end: Carbon, exercises: array<string, list<array{weight: ?float, reps: int}>>}>  $workouts
     * @param  array<string, string>  $names  Hevy name => our name
     * @param  array<string, int>  $ids  our name in lower case => exercise id
     */
    private function save(array $workouts, array $names, array $ids): void
    {
        foreach ($names as $name) {
            $ids[mb_strtolower($name)] ??= (function () use ($name) {
                [$group, $subgroup] = config('hevy.new')[$name];

                return Exercise::create(['name' => $name, 'muscle_group' => $group, 'subgroup' => $subgroup, 'is_custom' => true])->id;
            })();
        }

        // Every session belongs to a workout. A deleted one keeps these out of the list of workouts to start.
        $parent = Workout::onlyTrashed()->firstWhere('name', 'Hevy import');
        if (! $parent) {
            $parent = Workout::create(['name' => 'Hevy import']);
            $parent->delete();
        }

        foreach ($workouts as $workout) {
            $session = WorkoutSession::create([
                'workout_id' => $parent->id,
                'workout_name' => $workout['title'],
                'started_at' => $workout['start'],
                'finished_at' => $workout['end'],
            ]);

            // Two Hevy exercises can be the same one here; their sets are then joined.
            $setsByExercise = [];
            foreach ($workout['exercises'] as $hevyName => $sets) {
                $id = $ids[mb_strtolower($names[$hevyName])];
                $setsByExercise[$id] = [...$setsByExercise[$id] ?? [], ...$sets];
            }

            $position = 0;
            foreach ($setsByExercise as $exerciseId => $sets) {
                $session->exercises()
                    ->create(['exercise_id' => $exerciseId, 'position' => $position++, 'target_sets' => count($sets)])
                    ->sets()
                    ->createMany(array_map(fn (array $set, int $index) => [...$set, 'set_number' => $index + 1], $sets, array_keys($sets)));
            }
        }
    }
}
