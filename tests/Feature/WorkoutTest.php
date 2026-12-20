<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class WorkoutTest extends TestCase
{
    use BuildsWorkouts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function exercisesOf(Workout $workout): array
    {
        return $workout->fresh()->exercises->map(fn ($workoutExercise) => [$workoutExercise->exercise_id, $workoutExercise->target_sets])->all();
    }

    public function test_saves_exercises_in_the_given_order(): void
    {
        [$firstExercise, $secondExercise] = Exercise::factory()->count(2)->create();
        $this->post('/workouts', ['name' => 'Push day', 'exercises' => [
            ['exercise_id' => $secondExercise->id, 'target_sets' => 3], ['exercise_id' => $firstExercise->id, 'target_sets' => 5],
        ]])->assertRedirect('/');
        $this->assertSame([[$secondExercise->id, 3], [$firstExercise->id, 5]], $this->exercisesOf(Workout::sole()));
    }

    public function test_updating_replaces_reorders_and_removes_exercises(): void
    {
        $workout = $this->makeWorkout('Push', ['Bench' => 3, 'Fly' => 3, 'Dip' => 3]);
        [$bench, $fly] = [Exercise::firstWhere('name', 'Bench'), Exercise::firstWhere('name', 'Fly')];
        $curl = Exercise::factory()->create();

        $this->put("/workouts/{$workout->id}", ['name' => 'Push A', 'exercises' => [
            ['exercise_id' => $curl->id, 'target_sets' => 4],
            ['exercise_id' => $fly->id, 'target_sets' => 2],
            ['exercise_id' => $bench->id, 'target_sets' => 5],
        ]])->assertRedirect('/');

        $this->assertSame('Push A', $workout->fresh()->name);
        $this->assertSame([[$curl->id, 4], [$fly->id, 2], [$bench->id, 5]], $this->exercisesOf($workout));
    }

    /**
     * @return array<string, array{0: callable}>
     */
    public static function invalidBodies(): array
    {
        return [
            'empty name' => [fn (int $id) => ['name' => ' ', 'exercises' => [['exercise_id' => $id, 'target_sets' => 3]]], 'name'],
            'no exercises' => [fn (int $id) => ['name' => 'Push', 'exercises' => []], 'exercises'],
            'same exercise twice' => [fn (int $id) => ['name' => 'Push', 'exercises' => [
                ['exercise_id' => $id, 'target_sets' => 3], ['exercise_id' => $id, 'target_sets' => 3],
            ]], 'exercises.1.exercise_id'],
            'zero sets' => [fn (int $id) => ['name' => 'Push', 'exercises' => [['exercise_id' => $id, 'target_sets' => 0]]], 'exercises.0.target_sets'],
            'too many sets' => [fn (int $id) => ['name' => 'Push', 'exercises' => [['exercise_id' => $id, 'target_sets' => 21]]], 'exercises.0.target_sets'],
            'unknown exercise' => [fn (int $id) => ['name' => 'Push', 'exercises' => [['exercise_id' => $id + 99, 'target_sets' => 3]]], 'exercises.0.exercise_id'],
        ];
    }

    #[DataProvider('invalidBodies')]
    public function test_rejects_invalid_workouts(callable $body, string $field): void
    {
        $exercise = Exercise::factory()->create();

        $this->post('/workouts', $body($exercise->id))->assertSessionHasErrors($field);
        $this->assertSame(0, Workout::count());
    }

    public function test_archived_exercise_is_rejected_for_a_new_workout(): void
    {
        $archivedExercise = Exercise::factory()->create(['is_custom' => true, 'archived_at' => now()]);

        $this->post('/workouts', ['name' => 'Push', 'exercises' => [['exercise_id' => $archivedExercise->id, 'target_sets' => 3]]])
            ->assertSessionHasErrors('exercises.0.exercise_id');
    }

    public function test_archived_exercise_is_kept_when_the_workout_already_has_it(): void
    {
        $workout = $this->makeWorkout('Push', ['Landmine' => 3]);
        $landmine = Exercise::firstWhere('name', 'Landmine');
        $landmine->update(['is_custom' => true, 'archived_at' => now()]);

        $this->put("/workouts/{$workout->id}", ['name' => 'Push', 'exercises' => [['exercise_id' => $landmine->id, 'target_sets' => 4]]])
            ->assertSessionHasNoErrors();
        $this->assertSame([[$landmine->id, 4]], $this->exercisesOf($workout));
    }

    public function test_home_lists_workouts(): void
    {
        $this->makeWorkout('Push', ['Bench' => 3, 'Fly' => 3]);

        $this->get('/')->assertInertia(fn ($page) => $page
            ->component('Workouts/Index')
            ->where('workouts.0.name', 'Push')
            ->where('workouts.0.exerciseCount', 2));
    }

    public function test_deleting_hides_the_workout_but_keeps_its_row(): void
    {
        $workout = $this->makeWorkout('Push', ['Bench' => 3]);

        $this->delete("/workouts/{$workout->id}")->assertRedirect('/');

        $this->get('/')->assertInertia(fn ($page) => $page->has('workouts', 0));
        $this->assertSoftDeleted($workout);
        $this->assertSame(1, $workout->exercises()->count());
    }

    public function test_edit_page_shows_the_workout_in_order(): void
    {
        $workout = $this->makeWorkout('Push', ['Bench' => 5, 'Fly' => 3]);

        $this->get("/workouts/{$workout->id}/edit")->assertOk()->assertInertia(fn ($page) => $page
            ->component('Workouts/Form')
            ->where('workout.name', 'Push')
            ->where('workout.exercises.0.name', 'Bench')
            ->where('workout.exercises.0.targetSets', 5)
            ->has('exercises'));
    }
}
