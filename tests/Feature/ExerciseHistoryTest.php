<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Services\SessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class ExerciseHistoryTest extends TestCase
{
    use BuildsWorkouts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function id(string $name): int
    {
        return Exercise::firstWhere('name', $name)->id;
    }

    public function test_weighted_exercise_offers_weight_graphs(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5]]]);

        $this->get("/exercises/{$this->id('Bench')}")->assertOk()->assertInertia(fn ($page) => $page
            ->component('Exercises/Show')
            ->where('exercise.name', 'Bench')
            ->where('metrics', ['oneRepMax', 'weight', 'volume']));
    }

    public function test_bodyweight_exercise_offers_reps(): void
    {
        $pull = $this->makeWorkout('Pull', ['Pull-up' => 3]);
        $this->logSession($pull, '2026-12-01 18:00', ['Pull-up' => [[null, 8]]]);

        $this->get("/exercises/{$this->id('Pull-up')}")->assertInertia(fn ($page) => $page->where('metrics', ['reps']));
    }

    public function test_mixed_exercise_offers_both(): void
    {
        $pull = $this->makeWorkout('Pull', ['Pull-up' => 3]);
        $this->logSession($pull, '2026-12-01 18:00', ['Pull-up' => [[null, 8]]]);
        $this->logSession($pull, '2026-12-03 18:00', ['Pull-up' => [[10, 5]]]);

        $this->get("/exercises/{$this->id('Pull-up')}")->assertInertia(fn ($page) => $page
            ->where('metrics', ['oneRepMax', 'weight', 'volume', 'reps']));
    }

    public function test_sessions_from_all_workouts_newest_first(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $arms = $this->makeWorkout('Arms', ['Bench' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5], [80, 4]]]);
        $this->logSession($arms, '2026-12-05 18:00', ['Bench' => [[70, 10]]]);
        $this->logSession($push, '2026-12-08 18:00', ['Bench' => []]);

        $this->get("/exercises/{$this->id('Bench')}")->assertInertia(fn ($page) => $page
            ->has('sessions', 2)
            ->where('sessions.0.workoutName', 'Arms')
            ->where('sessions.0.finishedAt', '2026-12-05T18:00:00+00:00')
            ->where('sessions.0.startedAt', '2026-12-05T17:00:00+00:00')
            ->where('sessions.0.point.oneRepMax', 93.3)
            ->where('sessions.1.workoutName', 'Push')
            ->where('sessions.1.sets', [['number' => 1, 'weight' => 80, 'reps' => 5], ['number' => 2, 'weight' => 80, 'reps' => 4]])
            ->has('sessions.1.sessionExerciseId'));
    }

    public function test_the_workout_in_progress_is_excluded(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5]]]);
        $session = app(SessionService::class)->start($push);
        $this->putJson("/session-exercises/{$session->exercises[0]->id}/sets/1", ['weight' => 90, 'reps' => 3]);

        $this->get("/exercises/{$this->id('Bench')}")->assertInertia(fn ($page) => $page->has('sessions', 1));
    }

    public function test_history_remains_after_deleting_the_workout_and_archiving_the_exercise(): void
    {
        $push = $this->makeWorkout('Push', ['Landmine' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Landmine' => [[30, 8]]]);
        $this->delete("/workouts/{$push->id}");
        Exercise::firstWhere('name', 'Landmine')->update(['is_custom' => true, 'archived_at' => now()]);

        $this->get("/exercises/{$this->id('Landmine')}")->assertOk()->assertInertia(fn ($page) => $page
            ->has('sessions', 1)
            ->where('sessions.0.workoutName', 'Push'));
    }

    public function test_exercises_list_shows_the_best_set_of_the_latest_workout(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-11-20 18:00', ['Bench' => [[100, 5]]]);
        $this->logSession($push, '2026-12-12 18:00', ['Bench' => [[80, 7], [80, 6], [80, 5]]]);

        $this->get('/exercises')->assertInertia(fn ($page) => $page->where('exercises.0.best', '80 × 7'));
    }
}
