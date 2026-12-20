<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WorkoutService
{
    /**
     * Never-done workouts first, then the one done longest ago; it is probably next.
     *
     * @return list<array{id: int, name: string, exerciseCount: int, lastDoneAt: ?string}>
     */
    public function list(): array
    {
        return Workout::withCount('exercises')
            ->withMax(['sessions as last_done_at' => fn ($query) => $query->whereNotNull('finished_at')], 'finished_at')
            ->get()
            ->sortBy([
                fn (Workout $workoutA, Workout $workoutB) => ($workoutA->last_done_at !== null) <=> ($workoutB->last_done_at !== null),
                fn (Workout $workoutA, Workout $workoutB) => $workoutA->last_done_at <=> $workoutB->last_done_at,
                fn (Workout $workoutA, Workout $workoutB) => strcasecmp($workoutA->name, $workoutB->name),
            ])
            ->values()
            ->map(fn (Workout $workout) => [
                'id' => $workout->id,
                'name' => $workout->name,
                'exerciseCount' => $workout->exercises_count,
                'lastDoneAt' => $workout->last_done_at ? Carbon::parse($workout->last_done_at)->toIso8601String() : null,
            ])
            ->all();
    }

    /**
     * @return array{id: int, name: string, exercises: list<array{exerciseId: int, name: string, targetSets: int}>}
     */
    public function details(Workout $workout): array
    {
        return [
            'id' => $workout->id,
            'name' => $workout->name,
            'exercises' => $workout->exercises()->with('exercise')->get()
                ->map(fn (WorkoutExercise $workoutExercise) => [
                    'exerciseId' => $workoutExercise->exercise_id,
                    'name' => $workoutExercise->exercise->name,
                    'targetSets' => $workoutExercise->target_sets,
                ])->all(),
        ];
    }

    /**
     * Exercises that can be added to a workout.
     *
     * @return list<array<string, mixed>>
     */
    public function choosableExercises(): array
    {
        return Exercise::available()->orderBy('name')->get()
            ->map(fn (Exercise $exercise) => $exercise->toPayload())->all();
    }

    /**
     * @param  list<array{exercise_id: int, target_sets: int}>  $exercises  in order
     */
    public function create(string $name, array $exercises): Workout
    {
        return DB::transaction(function () use ($name, $exercises) {
            $workout = Workout::create(['name' => $name]);
            $this->saveExercises($workout, $exercises);

            return $workout;
        });
    }

    /**
     * Replaces the name and the exercises. Past and current sessions keep their own copy.
     *
     * @param  list<array{exercise_id: int, target_sets: int}>  $exercises  in order
     */
    public function update(Workout $workout, string $name, array $exercises): void
    {
        DB::transaction(function () use ($workout, $name, $exercises) {
            $workout->update(['name' => $name]);
            $workout->exercises()->delete();
            $this->saveExercises($workout, $exercises);
        });
    }

    /** Hides the workout; its history stays. */
    public function delete(Workout $workout): void
    {
        $workout->delete();
    }

    /**
     * @param  list<array{exercise_id: int, target_sets: int}>  $exercises
     */
    private function saveExercises(Workout $workout, array $exercises): void
    {
        foreach ($exercises as $position => $workoutExercise) {
            $workout->exercises()->create([
                'exercise_id' => $workoutExercise['exercise_id'],
                'position' => $position,
                'target_sets' => $workoutExercise['target_sets'],
            ]);
        }
    }
}
