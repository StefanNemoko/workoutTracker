<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExerciseRequest;
use App\Models\Exercise;
use App\Models\SessionExercise;
use App\Services\ExerciseStats;
use App\Services\LastPerformance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseController extends Controller
{
    public function index(LastPerformance $lastPerformance, ExerciseStats $stats): Response
    {
        $exercises = Exercise::available()->orderBy('name')->get();
        $last = $lastPerformance->for($exercises->pluck('id')->all());

        return Inertia::render('Exercises/Index', [
            'exercises' => $exercises->map(fn (Exercise $exercise) => $exercise->toPayload(
                isset($last[$exercise->id]) ? $stats->format($stats->bestSet($last[$exercise->id]['sets'])) : null,
            ))->all(),
        ]);
    }

    public function show(Exercise $exercise, ExerciseStats $stats): Response
    {
        $rows = SessionExercise::query()
            ->select('session_exercises.*')
            ->join('workout_sessions', 'workout_sessions.id', '=', 'session_exercises.workout_session_id')
            ->where('session_exercises.exercise_id', $exercise->id)
            ->whereNotNull('workout_sessions.finished_at')
            ->whereHas('sets')
            ->orderByDesc('workout_sessions.finished_at')
            ->with(['session', 'sets'])
            ->get();

        $sessions = $rows->map(function (SessionExercise $row) use ($stats) {
            $sets = $row->sets->map->toValue()->all();

            return [
                'id' => $row->session->id,
                'finishedAt' => $row->session->finished_at->toIso8601String(),
                'startedAt' => $row->session->started_at->toIso8601String(),
                'workoutName' => $row->session->workout_name,
                'sessionExerciseId' => $row->id,
                'sets' => $sets,
                'point' => $stats->point($sets),
            ];
        });

        $allSets = $sessions->flatMap(fn (array $session) => $session['sets']);
        $hasWeighted = $allSets->isEmpty() || $allSets->contains(fn (array $set) => $set['weight'] !== null);
        $hasBodyweight = $allSets->contains(fn (array $set) => $set['weight'] === null);

        return Inertia::render('Exercises/Show', [
            'exercise' => $exercise->toPayload(),
            'metrics' => [
                ...($hasWeighted ? ['oneRepMax', 'weight', 'volume'] : []),
                ...($hasBodyweight ? ['reps'] : []),
            ],
            'sessions' => $sessions->all(),
        ]);
    }

    public function store(ExerciseRequest $request): JsonResponse
    {
        $exercise = Exercise::create([...$request->validated(), 'is_custom' => true]);

        return response()->json($exercise->toPayload(), 201);
    }

    public function update(ExerciseRequest $request, Exercise $exercise): JsonResponse
    {
        $exercise->update($request->validated());

        return response()->json($exercise->toPayload());
    }

    public function destroy(Exercise $exercise): RedirectResponse
    {
        abort_unless($exercise->is_custom, 403);
        $exercise->update(['archived_at' => now()]);

        return redirect('/exercises');
    }
}
