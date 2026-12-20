<?php

namespace App\Services;

use App\Models\SessionExercise;
use App\Models\WorkoutSession;

/** Finished workouts with at least one saved set. */
class WorkoutHistory
{
    /**
     * @return list<array{id: int, workoutName: string, startedAt: string, finishedAt: string, exerciseCount: int, setCount: int}>
     */
    public function list(): array
    {
        return WorkoutSession::finished()
            ->whereHas('sets')
            ->withCount(['sets', 'exercises' => fn ($query) => $query->whereHas('sets')])
            ->orderByDesc('finished_at')
            ->get()
            ->map(fn (WorkoutSession $session) => [
                ...$this->summary($session),
                'exerciseCount' => $session->exercises_count,
                'setCount' => $session->sets_count,
            ])
            ->all();
    }

    /**
     * The exercises done in a workout, in order, with their sets. Skipped exercises are left out.
     *
     * @return array{session: array<string, mixed>, exercises: list<array<string, mixed>>}
     */
    public function details(WorkoutSession $session): array
    {
        $exercises = $session->exercises()->whereHas('sets')->with(['exercise', 'sets'])->get();

        return [
            'session' => $this->summary($session),
            'exercises' => $exercises->map(fn (SessionExercise $sessionExercise) => [
                'id' => $sessionExercise->id,
                'exerciseId' => $sessionExercise->exercise_id,
                'name' => $sessionExercise->exercise->name,
                'sets' => $sessionExercise->sets->map->toValue()->all(),
            ])->all(),
        ];
    }

    /**
     * @return array{id: int, workoutName: string, startedAt: string, finishedAt: string}
     */
    private function summary(WorkoutSession $session): array
    {
        return [
            'id' => $session->id,
            'workoutName' => $session->workout_name,
            'startedAt' => $session->started_at->toIso8601String(),
            'finishedAt' => $session->finished_at->toIso8601String(),
        ];
    }
}
