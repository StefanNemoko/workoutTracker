<?php

namespace Tests\Feature;

use App\Models\SetLog;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Services\SessionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use BuildsWorkouts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function service(): SessionService
    {
        return app(SessionService::class);
    }

    public function test_starting_twice_keeps_one_session(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->post("/workouts/{$push->id}/start")->assertRedirect('/session');
        $this->post("/workouts/{$push->id}/start")->assertRedirect('/session');
        $this->assertSame(1, WorkoutSession::count());
    }

    public function test_starting_another_workout_keeps_the_one_in_progress(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $legs = $this->makeWorkout('Legs', ['Squat' => 3]);

        $this->post("/workouts/{$push->id}/start");
        $this->post("/workouts/{$legs->id}/start")->assertRedirect('/session');

        $this->get('/session')->assertInertia(fn ($page) => $page
            ->component('Session/Show')
            ->where('session.workoutName', 'Push'));
    }

    public function test_the_database_allows_one_session_in_progress(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->service()->start($push);

        $this->expectException(UniqueConstraintViolationException::class);
        WorkoutSession::create(['workout_id' => $push->id, 'workout_name' => 'Push', 'started_at' => now()]);
    }

    public function test_session_page_shows_exercises_and_saved_sets(): void
    {
        $session = $this->service()->start($this->makeWorkout('Push', ['Bench' => 3, 'Fly' => 2]));
        $this->putJson("/session-exercises/{$session->exercises[0]->id}/sets/1", ['weight' => 80, 'reps' => 7]);

        $this->get('/session')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Session/Show')
            ->where('session.id', $session->id)
            ->where('session.stale', false)
            ->where('exercises.0.name', 'Bench')
            ->where('exercises.0.targetSets', 3)
            ->where('exercises.0.sets', [['number' => 1, 'weight' => 80, 'reps' => 7]])
            ->where('exercises.0.last', null)
            ->where('exercises.1.name', 'Fly'));
    }

    public function test_session_page_redirects_home_without_a_session(): void
    {
        $this->get('/session')->assertRedirect('/');
    }

    public function test_editing_the_workout_does_not_change_a_started_session(): void
    {
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $session = $this->service()->start($push);
        $push->exercises()->update(['target_sets' => 5]);
        $push->update(['name' => 'Push A']);

        $session->refresh();
        $this->assertSame('Push', $session->workout_name);
        $this->assertSame(3, $session->exercises[0]->target_sets);
    }

    public function test_finish_sets_finished_at(): void
    {
        $session = $this->service()->start($this->makeWorkout('Push', ['Bench' => 3]));
        $this->putJson("/session-exercises/{$session->exercises[0]->id}/sets/1", ['weight' => 80, 'reps' => 7]);
        $this->travel(50)->minutes();

        $this->post('/session/finish')->assertRedirect('/');

        $this->assertEquals(now()->startOfSecond(), $session->fresh()->finished_at);
    }

    public function test_finish_without_sets_deletes_the_session(): void
    {
        $this->service()->start($this->makeWorkout('Push', ['Bench' => 3]));

        $this->post('/session/finish')->assertRedirect('/');

        $this->assertSame(0, WorkoutSession::count());
    }

    public function test_discard_deletes_the_session_and_its_sets(): void
    {
        $session = $this->service()->start($this->makeWorkout('Push', ['Bench' => 3]));
        $this->putJson("/session-exercises/{$session->exercises[0]->id}/sets/1", ['weight' => 80, 'reps' => 7]);

        $this->delete('/session')->assertRedirect('/');

        $this->assertSame(0, WorkoutSession::count());
        $this->assertSame(0, SetLog::count());
    }

    public function test_stale_exactly_after_four_hours_from_the_last_set(): void
    {
        $this->freezeSecond();
        $session = $this->service()->start($this->makeWorkout('Push', ['Bench' => 3]));
        $this->travel(30)->minutes();
        $this->putJson("/session-exercises/{$session->exercises[0]->id}/sets/1", ['weight' => 80, 'reps' => 7]);

        $this->travel(4)->hours();
        $this->assertFalse($this->service()->isStale($session->fresh()));
        $this->travel(1)->seconds();
        $this->assertTrue($this->service()->isStale($session->fresh()));
    }

    public function test_stale_counts_from_the_start_without_sets(): void
    {
        $this->freezeSecond();
        $session = $this->service()->start($this->makeWorkout('Push', ['Bench' => 3]));

        $this->travel(4)->hours();
        $this->assertFalse($this->service()->isStale($session->fresh()));
        $this->travel(1)->seconds();
        $this->assertTrue($this->service()->isStale($session->fresh()));
    }

    public function test_finish_at_last_set_uses_when_the_last_set_was_first_saved(): void
    {
        $this->freezeSecond();
        $session = $this->service()->start($this->makeWorkout('Push', ['Bench' => 3]));
        $url = "/session-exercises/{$session->exercises[0]->id}/sets";
        $this->travel(10)->minutes();
        $this->putJson("$url/1", ['weight' => 80, 'reps' => 7]);
        $this->travel(5)->minutes();
        $this->putJson("$url/2", ['weight' => 80, 'reps' => 6]);
        $lastSetAt = now()->toImmutable();
        $this->travel(6)->hours();
        $this->putJson("$url/1", ['weight' => 80, 'reps' => 8]);

        $this->post('/session/finish', ['at_last_set' => true])->assertRedirect('/');

        $this->assertEquals($lastSetAt, $session->fresh()->finished_at);
    }
}
