<?php

namespace App\Services;

use App\Models\SessionExercise;
use Illuminate\Support\Carbon;

class LastPerformance
{
    /**
     * For each exercise, the sets from the most recent finished workout that has at least
     * one saved set of it, whichever workout that was. Exercises without history are absent.
     *
     * @param  list<int>  $exerciseIds
     * @return array<int, array{date: Carbon, workoutId: int, workoutName: string, sets: list<array{number: int, weight: ?float, reps: int}>}>
     */
    public function for(array $exerciseIds): array
    {
        $lastPerformanceByExerciseId = [];

        foreach (array_unique($exerciseIds) as $exerciseId) {
            $latestSessionExercise = SessionExercise::query()
                ->select('session_exercises.*')
                ->join('workout_sessions', 'workout_sessions.id', '=', 'session_exercises.workout_session_id')
                ->where('session_exercises.exercise_id', $exerciseId)
                ->whereNotNull('workout_sessions.finished_at')
                ->whereHas('sets')
                ->orderByDesc('workout_sessions.finished_at')
                ->orderByDesc('session_exercises.id')
                ->with(['session', 'sets'])
                ->first();

            if ($latestSessionExercise) {
                $lastPerformanceByExerciseId[$exerciseId] = [
                    'date' => $latestSessionExercise->session->finished_at,
                    'workoutId' => $latestSessionExercise->session->workout_id,
                    'workoutName' => $latestSessionExercise->session->workout_name,
                    'sets' => $latestSessionExercise->sets->map->toValue()->all(),
                ];
            }
        }

        return $lastPerformanceByExerciseId;
    }
}
