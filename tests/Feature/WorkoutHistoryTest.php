<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class WorkoutHistoryTest extends TestCase
{
    use BuildsWorkouts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_lists_finished_workouts_newest_first(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3, 'Dip' => 3]);
        $pull = $this->makeWorkout('Pull', ['Pull-up' => 3]);
        $olderSession = $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[80, 5], [80, 4]]]);
        $this->logSession($pull, '2026-12-03 18:00', ['Pull-up' => [[null, 8]]]);

        $this->get('/history')->assertOk()->assertInertia(fn ($page) => $page
            ->component('History/Index')
            ->has('sessions', 2)
            ->where('sessions.0.workoutName', 'Pull')
            ->where('sessions.1', [
                'id' => $olderSession->id,
                'workoutName' => 'Push',
                'startedAt' => '2026-12-01T17:00:00+00:00',
                'finishedAt' => '2026-12-01T18:00:00+00:00',
                'exerciseCount' => 1,
                'setCount' => 2,
            ]));
    }

    public function test_leaves_out_workouts_without_sets_and_the_one_in_progress(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-12-01 18:00', ['Bench' => []]);
        $activeSession = app(SessionService::class)->start($push);
        $this->putJson("/session-exercises/{$activeSession->exercises[0]->id}/sets/1", ['weight' => 90, 'reps' => 3])->assertSuccessful();

        $this->get('/history')->assertInertia(fn ($page) => $page->has('sessions', 0));
        $this->get("/history/{$activeSession->id}")->assertNotFound();
    }

    public function test_shows_the_exercises_done_in_order_even_after_deleting_the_workout(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3, 'Fly' => 3, 'Dip' => 3]);
        $session = $this->logSession($push, '2026-12-01 18:00', ['Bench' => [[82.5, 5]], 'Dip' => [[null, 12]]]);
        $this->delete("/workouts/{$push->id}");

        $this->get("/history/{$session->id}")->assertOk()->assertInertia(fn ($page) => $page
            ->component('History/Show')
            ->where('session.workoutName', 'Push')
            ->has('exercises', 2)
            ->where('exercises.0.name', 'Bench')
            ->where('exercises.0.sets', [['number' => 1, 'weight' => 82.5, 'reps' => 5]])
            ->where('exercises.1.name', 'Dip')
            ->where('exercises.1.sets', [['number' => 1, 'weight' => null, 'reps' => 12]]));
    }

    public function test_requires_a_login(): void
    {
        $this->post('/logout');

        $this->get('/history')->assertRedirect('/login');
        $this->get('/history/1')->assertRedirect('/login');
    }
}
