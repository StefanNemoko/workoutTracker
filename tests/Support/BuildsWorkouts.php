<?php

namespace Tests\Support;

use App\Models\Exercise;
use App\Models\Workout;

trait BuildsWorkouts
{
    /**
     * @param  array<string, int>  $setsByExerciseName  exercise name => target sets, in order
     */
    protected function makeWorkout(string $name, array $setsByExerciseName): Workout
    {
        $workout = Workout::create(['name' => $name]);
        $position = 0;
        foreach ($setsByExerciseName as $exerciseName => $sets) {
            $exercise = Exercise::firstOrCreate(['name' => $exerciseName], ['muscle_group' => 'chest']);
            $workout->exercises()->create([
                'exercise_id' => $exercise->id,
                'position' => $position++,
                'target_sets' => $sets,
            ]);
        }

        return $workout;
    }
}
