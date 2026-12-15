<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkoutSession;
use App\Services\SessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class HomeOrderTest extends TestCase
{
    use BuildsWorkouts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_never_done_first_then_longest_ago(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $pull = $this->makeWorkout('Pull', ['Row' => 3]);
        $this->makeWorkout('Legs', ['Squat' => 3]);
        $this->logSession($push, '2026-12-10 18:00', ['Bench' => [[80, 5]]]);
        $this->logSession($pull, '2026-12-01 18:00', ['Row' => [[60, 8]]]);
        $this->logSession($pull, '2026-12-08 18:00', ['Row' => [[60, 8]]]);

        $this->get('/')->assertInertia(fn ($page) => $page
            ->where('workouts.0.name', 'Legs')
            ->where('workouts.0.lastDoneAt', null)
            ->where('workouts.1.name', 'Pull')
            ->where('workouts.1.lastDoneAt', '2026-12-08T18:00:00+00:00')
            ->where('workouts.2.name', 'Push')
            ->where('active', null));
    }

    public function test_shows_the_workout_in_progress(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        app(SessionService::class)->start($push);

        $this->get('/')->assertInertia(fn ($page) => $page->where('active.workoutName', 'Push')->has('active.startedAt'));
    }

    public function test_deleting_a_workout_keeps_its_sessions(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-12-10 18:00', ['Bench' => [[80, 5]]]);

        $this->delete("/workouts/{$push->id}");

        $this->assertSame(1, WorkoutSession::count());
    }
}
