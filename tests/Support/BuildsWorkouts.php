<?php

namespace Tests\Support;

use App\Models\Exercise;
use App\Models\Workout;
use App\Models\WorkoutSession;
use Illuminate\Support\Carbon;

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

    /**
     * A finished session, started one hour before it finished.
     *
     * @param  array<string, list<array{0: ?float, 1: int}>>  $setsByExerciseName  exercise name => [[weight, reps], ...]
     */
    protected function logSession(Workout $workout, string $finishedAt, array $setsByExerciseName): WorkoutSession
    {
        $finished = Carbon::parse($finishedAt);
        $session = WorkoutSession::create([
            'workout_id' => $workout->id,
            'workout_name' => $workout->name,
            'started_at' => $finished->copy()->subHour(),
            'finished_at' => $finished,
        ]);

        foreach ($workout->exercises as $position => $workoutExercise) {
            $sessionExercise = $session->exercises()->create([
                'exercise_id' => $workoutExercise->exercise_id,
                'position' => $position,
                'target_sets' => $workoutExercise->target_sets,
            ]);
            $name = $workoutExercise->exercise->name;
            foreach ($setsByExerciseName[$name] ?? [] as $index => [$weight, $reps]) {
                $set = $sessionExercise->sets()->make(['set_number' => $index + 1, 'weight' => $weight, 'reps' => $reps]);
                $set->created_at = $set->updated_at = $finished->copy()->subMinutes(30)->addMinutes($index);
                $set->save();
            }
        }

        return $session;
    }
}
