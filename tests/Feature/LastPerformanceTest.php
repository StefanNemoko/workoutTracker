<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Services\LastPerformance;
use App\Services\SessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class LastPerformanceTest extends TestCase
{
    use BuildsWorkouts, RefreshDatabase;

    public function test_last_time_comes_from_the_newest_finished_workout_with_sets(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $arms = $this->makeWorkout('Arms', ['Bench' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5]]]);
        $this->logSession($arms, '2026-12-05 18:00', ['Bench' => [[70, 10]]]);
        $this->logSession($push, '2026-12-08 18:00', ['Bench' => []]);
        $id = Exercise::firstWhere('name', 'Bench')->id;
        $lastTime = app(LastPerformance::class)->for([$id])[$id];
        $this->assertSame('Arms', $lastTime['workoutName']);
        $this->assertSame($arms->id, $lastTime['workoutId']);
        $this->assertSame([['number' => 1, 'weight' => 70.0, 'reps' => 10]], $lastTime['sets']);
    }

    public function test_the_workout_in_progress_does_not_count(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5]]]);
        $session = app(SessionService::class)->start($push);
        $this->actingAs(User::factory()->create())
            ->putJson("/session-exercises/{$session->exercises[0]->id}/sets/1", ['weight' => 90, 'reps' => 3]);

        $id = Exercise::firstWhere('name', 'Bench')->id;
        $this->assertSame(80.0, app(LastPerformance::class)->for([$id])[$id]['sets'][0]['weight']);
    }

    public function test_exercises_without_history_are_absent(): void
    {
        $this->makeWorkout('Push', ['Bench' => 3]);
        $id = Exercise::firstWhere('name', 'Bench')->id;

        $this->assertSame([], app(LastPerformance::class)->for([$id]));
    }

    public function test_session_page_names_last_time_only_from_another_workout(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3, 'Fly' => 3]);
        $arms = $this->makeWorkout('Arms', ['Fly' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5], [80, 4]], 'Fly' => [[10, 12]]]);
        $this->logSession($arms, '2026-12-03 18:00', ['Fly' => [[12, 10]]]);
        app(SessionService::class)->start($push);

        $this->actingAs(User::factory()->create())->get('/session')->assertInertia(fn ($page) => $page
            ->where('exercises.0.last.workoutName', null)
            ->where('exercises.0.last.sets', [['number' => 1, 'weight' => 80, 'reps' => 5], ['number' => 2, 'weight' => 80, 'reps' => 4]])
            ->where('exercises.1.last.workoutName', 'Arms')
            ->where('exercises.1.last.sets.0.weight', 12));
    }
}
