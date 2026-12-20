<?php

namespace App\Http\Controllers;

use App\Models\SessionExercise;
use App\Models\WorkoutSession;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    public function index(): Response
    {
        $sessions = WorkoutSession::finished()
            ->whereHas('sets')
            ->withCount(['sets', 'exercises' => fn ($query) => $query->whereHas('sets')])
            ->orderByDesc('finished_at')
            ->get();

        return Inertia::render('History/Index', [
            'sessions' => $sessions->map(fn (WorkoutSession $session) => [
                ...$this->summary($session),
                'exerciseCount' => $session->exercises_count,
                'setCount' => $session->sets_count,
            ])->all(),
        ]);
    }

    public function show(WorkoutSession $session): Response
    {
        abort_if($session->finished_at === null, 404);

        $exercises = $session->exercises()->whereHas('sets')->with(['exercise', 'sets'])->get();

        return Inertia::render('History/Show', [
            'session' => $this->summary($session),
            'exercises' => $exercises->map(fn (SessionExercise $row) => [
                'id' => $row->id,
                'exerciseId' => $row->exercise_id,
                'name' => $row->exercise->name,
                'sets' => $row->sets->map->toValue()->all(),
            ])->all(),
        ]);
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
