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
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $importedStartTimes = WorkoutSession::pluck('started_at')->mapWithKeys(fn (Carbon $startedAt) => [$startedAt->getTimestamp() => true]);
        $newWorkouts = array_filter($workouts, fn (array $workout) => ! $importedStartTimes->has($workout['start']->getTimestamp()));
        $workoutsWithoutSets = array_filter($newWorkouts, fn (array $workout) => $workout['exercises'] === []);
        $newWorkouts = array_diff_key($newWorkouts, $workoutsWithoutSets);
        usort($newWorkouts, fn (array $a, array $b) => $a['start'] <=> $b['start']);

        // Hevy name => our name, for everything about to be imported.
        $appNameByHevyName = [];
        $setCountByHevyName = [];
        foreach ($newWorkouts as $workout) {
            foreach ($workout['exercises'] as $hevyName => $exerciseSets) {
                $appNameByHevyName[$hevyName] = config('hevy.exercises')[$hevyName] ?? $hevyName;
                $setCountByHevyName[$hevyName] = ($setCountByHevyName[$hevyName] ?? 0) + count($exerciseSets);
            }
        }
        ksort($appNameByHevyName);

        $exercisesByLowercaseName = Exercise::available()->get()->keyBy(fn (Exercise $exercise) => mb_strtolower($exercise->name));
        $unmappedExercises = array_filter($appNameByHevyName, fn (string $name) => ! $exercisesByLowercaseName->has(mb_strtolower($name)) && ! isset(config('hevy.new')[$name]));
        if ($unmappedExercises) {
            $this->error('Nothing was imported. Add these exercises to config/hevy.php first:');
            foreach (array_keys($unmappedExercises) as $hevyName) {
                $this->line("  {$hevyName}");
            }

            return self::FAILURE;
        }

        if ($appNameByHevyName) {
            $this->table(['Hevy', 'Here', 'Sets'], array_map(fn (string $hevyName, string $name) => [
                $hevyName,
                $name.($exercisesByLowercaseName->has(mb_strtolower($name)) ? '' : ' (new)'),
                $setCountByHevyName[$hevyName],
            ], array_keys($appNameByHevyName), $appNameByHevyName));
        }
        foreach ($this->skippedSets as $skipReason => $count) {
            $this->line("Sets left out, {$skipReason}: {$count}");
        }
        $this->line('Workouts already imported: '.(count($workouts) - count($newWorkouts) - count($workoutsWithoutSets)));
        if ($workoutsWithoutSets) {
            $this->line('Workouts left out, no sets to import: '.count($workoutsWithoutSets));
        }

        $importSummary = count($newWorkouts).' workouts with '.array_sum($setCountByHevyName).' sets';
        if ($this->option('dry-run')) {
            $this->info("Would import {$importSummary}. Nothing was saved.");

            return self::SUCCESS;
        }

        if ($newWorkouts) {
            DB::transaction(fn () => $this->save($newWorkouts, $appNameByHevyName, $exercisesByLowercaseName->map->id->all()));
        }
        $this->info("Imported {$importSummary}.");

        return self::SUCCESS;
    }

    /**
     * Groups the rows by workout, leaving out warm-ups and timed sets.
     *
     * @return array<string, array{title: string, start: Carbon, end: Carbon, exercises: array<string, list<array{weight: ?float, reps: int}>>}>
     */
    private function read(string $path): array
    {
        $csv = is_file($path) ? fopen($path, 'r') : false;
        if (! $csv) {
            throw new RuntimeException("Can't read {$path}.");
        }

        try {
            $columns = fgetcsv($csv, escape: '') ?: [];
            $columns = array_map(fn (?string $columnName) => trim((string) $columnName, "\u{FEFF}\" "), $columns);
            if ($missing = array_diff(self::COLUMNS, $columns)) {
                throw new RuntimeException('This is not a Hevy export in kg. Missing columns: '.implode(', ', $missing).'.');
            }

            $workouts = [];
            for ($rowNumber = 2; ($cells = fgetcsv($csv, escape: '')) !== false; $rowNumber++) {
                if ($cells === [null]) {
                    continue;
                }
                if (count($cells) !== count($columns)) {
                    throw new RuntimeException("Row {$rowNumber} has the wrong number of columns.");
                }
                $row = array_combine($columns, $cells);

                $workoutKey = $row['start_time'];
                $workouts[$workoutKey] ??= [
                    'title' => $row['title'],
                    'start' => $this->time($row['start_time'], $rowNumber),
                    'end' => $this->time($row['end_time'], $rowNumber),
                    'exercises' => [],
                ];

                $skipReason = match (true) {
                    $row['set_type'] === 'warmup' => 'warm-up',
                    $row['reps'] === '' || $row['reps'] === '0' => 'no reps',
                    default => null,
                };
                if ($skipReason) {
                    $this->skippedSets[$skipReason] = ($this->skippedSets[$skipReason] ?? 0) + 1;

                    continue;
                }
                if (! ctype_digit($row['reps']) || ($row['weight_kg'] !== '' && ! is_numeric($row['weight_kg']))) {
                    throw new RuntimeException("Row {$rowNumber} has an invalid weight or number of reps.");
                }

                $weight = round((float) $row['weight_kg'], 2);
                $workouts[$workoutKey]['exercises'][$row['exercise_title']][] = [
                    'weight' => $weight > 0 ? $weight : null,
                    'reps' => (int) $row['reps'],
                ];
            }
        } finally {
            fclose($csv);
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
     * @param  array<string, string>  $appNameByHevyName  Hevy name => our name
     * @param  array<string, int>  $exerciseIdByLowercaseName  our name in lower case => exercise id
     */
    private function save(array $workouts, array $appNameByHevyName, array $exerciseIdByLowercaseName): void
    {
        foreach ($appNameByHevyName as $name) {
            $exerciseIdByLowercaseName[mb_strtolower($name)] ??= (function () use ($name) {
                [$group, $subgroup] = config('hevy.new')[$name];

                return Exercise::create(['name' => $name, 'muscle_group' => $group, 'subgroup' => $subgroup, 'is_custom' => true])->id;
            })();
        }

        // Every session belongs to a workout. A deleted one keeps these out of the list of workouts to start.
        $importWorkout = Workout::onlyTrashed()->firstWhere('name', 'Hevy import');
        if (! $importWorkout) {
            $importWorkout = Workout::create(['name' => 'Hevy import']);
            $importWorkout->delete();
        }

        foreach ($workouts as $workout) {
            $session = WorkoutSession::create([
                'workout_id' => $importWorkout->id,
                'workout_name' => $workout['title'],
                'started_at' => $workout['start'],
                'finished_at' => $workout['end'],
            ]);

            // Two Hevy exercises can be the same one here; their sets are then joined.
            $setsByExerciseId = [];
            foreach ($workout['exercises'] as $hevyName => $setCountByHevyName) {
                $id = $exerciseIdByLowercaseName[mb_strtolower($appNameByHevyName[$hevyName])];
                $setsByExerciseId[$id] = [...$setsByExerciseId[$id] ?? [], ...$setCountByHevyName];
            }

            $position = 0;
            foreach ($setsByExerciseId as $exerciseId => $setCountByHevyName) {
                $session->exercises()
                    ->create(['exercise_id' => $exerciseId, 'position' => $position++, 'target_sets' => count($setCountByHevyName)])
                    ->sets()
                    ->createMany(array_map(fn (array $set, int $index) => [...$set, 'set_number' => $index + 1], $setCountByHevyName, array_keys($setCountByHevyName)));
            }
        }
    }
}
