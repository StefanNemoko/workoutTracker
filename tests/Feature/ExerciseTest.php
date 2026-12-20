<?php

namespace Tests\Feature;

use App\Enums\MuscleGroup;
use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\ExerciseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExerciseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_seeder_covers_every_group_and_can_run_twice(): void
    {
        $this->seed(ExerciseSeeder::class);
        $seededExerciseCount = Exercise::count();

        $this->assertGreaterThanOrEqual(55, $seededExerciseCount);
        $this->assertLessThanOrEqual(70, $seededExerciseCount);
        $this->assertSame(0, Exercise::where('is_custom', true)->count());
        foreach (MuscleGroup::cases() as $group) {
            $this->assertTrue(Exercise::where('muscle_group', $group)->exists(), $group->value);
            foreach ($group->subgroups() as $subgroup) {
                $this->assertTrue(
                    Exercise::where('muscle_group', $group)->where('subgroup', $subgroup)->exists(),
                    "{$group->value} / {$subgroup}",
                );
            }
        }

        $this->seed(ExerciseSeeder::class);
        $this->assertSame($seededExerciseCount, Exercise::count());
    }

    public function test_index_lists_available_exercises(): void
    {
        $bench = Exercise::factory()->create(['name' => 'Bench press']);

        $this->get('/exercises')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Exercises/Index')
            ->where('exercises.0', [
                'id' => $bench->id,
                'name' => 'Bench press',
                'muscleGroup' => 'chest',
                'subgroup' => null,
                'isCustom' => false,
                'best' => null,
            ]));
    }

    public function test_creates_an_own_exercise(): void
    {
        $this->postJson('/exercises', ['name' => 'Landmine press', 'muscle_group' => 'shoulders', 'subgroup' => 'Front'])
            ->assertCreated()
            ->assertJson(['name' => 'Landmine press', 'muscleGroup' => 'shoulders', 'subgroup' => 'Front', 'isCustom' => true]);
    }

    public function test_rejects_a_subgroup_from_another_group(): void
    {
        $this->postJson('/exercises', ['name' => 'Odd curl', 'muscle_group' => 'legs', 'subgroup' => 'Biceps'])
            ->assertUnprocessable()->assertJsonValidationErrors('subgroup');
    }

    public function test_requires_a_subgroup_when_the_group_has_them(): void
    {
        $this->postJson('/exercises', ['name' => 'Some row', 'muscle_group' => 'back'])
            ->assertUnprocessable()->assertJsonValidationErrors('subgroup');
    }

    public function test_rejects_a_subgroup_for_a_group_without_them(): void
    {
        $this->postJson('/exercises', ['name' => 'Some press', 'muscle_group' => 'chest', 'subgroup' => 'Front'])
            ->assertUnprocessable()->assertJsonValidationErrors('subgroup');
    }

    public function test_rejects_a_name_already_in_use_ignoring_case(): void
    {
        Exercise::factory()->create(['name' => 'Bench press']);

        $this->postJson('/exercises', ['name' => 'BENCH PRESS', 'muscle_group' => 'chest'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_an_archived_name_can_be_reused(): void
    {
        Exercise::factory()->create(['name' => 'Cable fly', 'is_custom' => true, 'archived_at' => now()]);

        $this->postJson('/exercises', ['name' => 'Cable fly', 'muscle_group' => 'chest'])->assertCreated();
    }

    public function test_renames_an_own_exercise(): void
    {
        $own = Exercise::factory()->create(['name' => 'Landmine', 'is_custom' => true, 'muscle_group' => 'chest']);

        $this->putJson("/exercises/{$own->id}", ['name' => 'Landmine press', 'muscle_group' => 'chest'])->assertOk();
        $this->assertSame('Landmine press', $own->fresh()->name);
    }

    public function test_built_in_exercises_cannot_be_renamed_or_archived(): void
    {
        $bench = Exercise::factory()->create(['name' => 'Bench press']);

        $this->putJson("/exercises/{$bench->id}", ['name' => 'Bench', 'muscle_group' => 'chest'])->assertForbidden();
        $this->deleteJson("/exercises/{$bench->id}")->assertForbidden();
        $this->assertSame('Bench press', $bench->fresh()->name);
        $this->assertNull($bench->fresh()->archived_at);
    }

    public function test_archived_own_exercise_leaves_the_list(): void
    {
        $own = Exercise::factory()->create(['name' => 'Landmine press', 'is_custom' => true]);

        $this->delete("/exercises/{$own->id}")->assertRedirect('/exercises');

        $this->assertNotNull($own->fresh()->archived_at);
        $this->get('/exercises')->assertInertia(fn ($page) => $page->has('exercises', 0));
    }
}
