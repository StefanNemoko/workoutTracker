<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\SetLog;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutSession;
use Database\Seeders\ExerciseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportHevyTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = '"title","start_time","end_time","description","exercise_title","superset_id","exercise_notes","set_index","set_type","weight_kg","reps","distance_km","duration_seconds","rpe"';

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ExerciseSeeder::class);
        $this->file = tempnam(sys_get_temp_dir(), 'hevy');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        parent::tearDown();
    }

    private function row(string $start, string $exercise, string $type, string $weight, string $reps, string $seconds = ''): string
    {
        [$date] = explode(',', $start);

        return "\"Workout 💪\",\"{$start}\",\"{$date}, 23:00\",\"\",\"{$exercise}\",,\"two\nlines\",0,\"{$type}\",{$weight},{$reps},,{$seconds},";
    }

    private function write(string ...$rows): void
    {
        file_put_contents($this->file, implode("\r\n", [self::HEADER, ...$rows]));
    }

    private function import(array $options = [])
    {
        return $this->artisan('hevy:import', ['file' => $this->file, ...$options]);
    }

    public function test_imports_workouts_and_leaves_out_warm_ups_and_timed_sets(): void
    {
        $this->write(
            $this->row('14 Dec 2026, 17:46', 'Bench Press (Barbell)', 'warmup', '40', '10'),
            $this->row('14 Dec 2026, 17:46', 'Bench Press (Barbell)', 'normal', '82.5', '5'),
            $this->row('14 Dec 2026, 17:46', 'Bench Press (Barbell)', 'failure', '80', '4'),
            $this->row('14 Dec 2026, 17:46', 'Hamstring Stretch', 'normal', '', '', '30'),
            $this->row('14 Dec 2026, 17:46', 'Chest Fly (Machine)', 'normal', '0', '12'),
            $this->row('16 Jun 2026, 18:02', 'Pull Up', 'normal', '', '8'),
        );

        $this->import()->assertSuccessful();

        [$summer, $winter] = WorkoutSession::orderBy('started_at')->get();
        $this->assertSame('2026-06-16T16:02:00+00:00', $summer->started_at->toIso8601String());
        $this->assertSame('2026-12-14T16:46:00+00:00', $winter->started_at->toIso8601String());
        $this->assertSame('2026-12-14T22:00:00+00:00', $winter->finished_at->toIso8601String());
        $this->assertSame('Workout 💪', $winter->workout_name);
        $this->assertSame(['Bench press', 'Chest fly machine'], $winter->exercises->map->exercise->map->name->all());
        $this->assertEquals([
            ['number' => 1, 'weight' => 82.5, 'reps' => 5],
            ['number' => 2, 'weight' => 80.0, 'reps' => 4],
        ], $winter->exercises[0]->sets->map->toValue()->all());
        $this->assertNull($winter->exercises[1]->sets[0]->weight);
        $this->assertTrue(Exercise::firstWhere('name', 'Chest fly machine')->is_custom);

        $this->assertSame(0, Workout::count());
        $this->actingAs(User::factory()->create())->get('/history')
            ->assertInertia(fn ($page) => $page->has('sessions', 2));
    }

    public function test_running_again_only_adds_new_workouts(): void
    {
        $firstWorkoutRow = $this->row('1 Dec 2026, 18:00', 'Squat (Barbell)', 'normal', '100', '5');
        $this->write($firstWorkoutRow);
        $this->import()->assertSuccessful();

        $this->write($this->row('3 Dec 2026, 18:00', 'Squat (Barbell)', 'normal', '105', '5'), $firstWorkoutRow);
        $this->import()->expectsOutputToContain('Imported 1 workouts with 1 sets.')->assertSuccessful();

        $this->assertSame(2, WorkoutSession::count());
        $this->assertSame(1, Workout::withTrashed()->count());
    }

    public function test_joins_sets_of_hevy_exercises_that_are_one_exercise_here(): void
    {
        $this->write(
            $this->row('1 Dec 2026, 18:00', 'Decline Crunch', 'normal', '', '15'),
            $this->row('1 Dec 2026, 18:00', 'Decline Crunch (Weighted)', 'normal', '10', '12'),
        );
        $this->import()->assertSuccessful();

        $this->assertSame([1, 2], WorkoutSession::sole()->exercises->sole()->sets->pluck('set_number')->all());
    }

    public function test_dry_run_saves_nothing(): void
    {
        $this->write($this->row('1 Dec 2026, 18:00', 'Chest Fly (Machine)', 'normal', '50', '10'));
        $exerciseCountBefore = Exercise::count();

        $this->import(['--dry-run' => true])->expectsOutputToContain('Would import 1 workouts')->assertSuccessful();

        $this->assertSame(0, SetLog::count() + WorkoutSession::count() + Workout::withTrashed()->count());
        $this->assertSame($exerciseCountBefore, Exercise::count());
    }

    public function test_an_unknown_exercise_stops_the_import(): void
    {
        $this->write(
            $this->row('1 Dec 2026, 18:00', 'Squat (Barbell)', 'normal', '100', '5'),
            $this->row('1 Dec 2026, 18:00', 'Zercher Squat', 'normal', '60', '5'),
        );

        $this->import()->expectsOutputToContain('Zercher Squat')->assertFailed();
        $this->assertSame(0, WorkoutSession::count());
    }

    public function test_rejects_other_files(): void
    {
        file_put_contents($this->file, "title,weight_lbs\nPush,100");
        $this->import()->expectsOutputToContain('weight_kg')->assertFailed();
    }
}
