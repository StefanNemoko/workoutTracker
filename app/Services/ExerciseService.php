<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\SessionExercise;

class ExerciseService
{
    public function __construct(
        private LastPerformance $lastPerformance,
        private ExerciseStats $stats,
    ) {}

    /**
     * Available exercises with the best set of the last time each was done.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        $exercises = Exercise::available()->orderBy('name')->get();
        $lastPerformanceByExerciseId = $this->lastPerformance->for($exercises->pluck('id')->all());

        return $exercises->map(fn (Exercise $exercise) => $exercise->toPayload(
            isset($lastPerformanceByExerciseId[$exercise->id]) ? $this->stats->format($this->stats->bestSet($lastPerformanceByExerciseId[$exercise->id]['sets'])) : null,
        ))->all();
    }

    /**
     * Every finished workout with saved sets of this exercise, newest first, and the graphs it can show.
     *
     * @return array{metrics: list<string>, sessions: list<array<string, mixed>>}
     */
    public function history(Exercise $exercise): array
    {
        $sessionExercises = SessionExercise::query()
            ->select('session_exercises.*')
            ->join('workout_sessions', 'workout_sessions.id', '=', 'session_exercises.workout_session_id')
            ->where('session_exercises.exercise_id', $exercise->id)
            ->whereNotNull('workout_sessions.finished_at')
            ->whereHas('sets')
            ->orderByDesc('workout_sessions.finished_at')
            ->with(['session', 'sets'])
            ->get();

        $sessions = $sessionExercises->map(function (SessionExercise $sessionExercise) {
            $sets = $sessionExercise->sets->map->toValue()->all();

            return [
                'id' => $sessionExercise->session->id,
                'finishedAt' => $sessionExercise->session->finished_at->toIso8601String(),
                'startedAt' => $sessionExercise->session->started_at->toIso8601String(),
                'workoutName' => $sessionExercise->session->workout_name,
                'sessionExerciseId' => $sessionExercise->id,
                'sets' => $sets,
                'point' => $this->stats->point($sets),
            ];
        });

        $allSets = $sessions->flatMap(fn (array $session) => $session['sets']);
        $hasWeighted = $allSets->isEmpty() || $allSets->contains(fn (array $set) => $set['weight'] !== null);
        $hasBodyweight = $allSets->contains(fn (array $set) => $set['weight'] === null);

        return [
            'metrics' => [
                ...($hasWeighted ? ['oneRepMax', 'weight', 'volume'] : []),
                ...($hasBodyweight ? ['reps'] : []),
            ],
            'sessions' => $sessions->all(),
        ];
    }

    /**
     * @param  array{name: string, muscle_group: string, subgroup: ?string}  $exerciseValues
     */
    public function create(array $exerciseValues): Exercise
    {
        return Exercise::create([...$exerciseValues, 'is_custom' => true]);
    }

    /**
     * @param  array{name: string, muscle_group: string, subgroup: ?string}  $exerciseValues
     */
    public function update(Exercise $exercise, array $exerciseValues): Exercise
    {
        $exercise->update($exerciseValues);

        return $exercise;
    }

    /** Hides an own exercise; its history stays. */
    public function archive(Exercise $exercise): void
    {
        $exercise->update(['archived_at' => now()]);
    }
}
