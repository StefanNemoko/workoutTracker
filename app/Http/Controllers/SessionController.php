<?php

namespace App\Http\Controllers;

use App\Models\SessionExercise;
use App\Models\Workout;
use App\Services\LastPerformance;
use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function __construct(private SessionService $sessions) {}

    public function start(Workout $workout): RedirectResponse
    {
        $this->sessions->start($workout);

        return redirect('/session');
    }

    public function show(LastPerformance $lastPerformance): Response|RedirectResponse
    {
        $session = $this->sessions->active();
        if (! $session) {
            return redirect('/');
        }

        $session->load(['exercises.exercise', 'exercises.sets']);
        $last = $lastPerformance->for($session->exercises->pluck('exercise_id')->all());
        $lastSetAt = $this->sessions->lastSetAt($session);

        return Inertia::render('Session/Show', [
            'session' => [
                'id' => $session->id,
                'workoutName' => $session->workout_name,
                'startedAt' => $session->started_at->toIso8601String(),
                'stale' => $this->sessions->isStale($session),
                'lastSetAt' => $lastSetAt?->toIso8601String(),
            ],
            'exercises' => $session->exercises->map(function (SessionExercise $row) use ($last, $session) {
                $previous = $last[$row->exercise_id] ?? null;

                return [
                    'id' => $row->id,
                    'exerciseId' => $row->exercise_id,
                    'name' => $row->exercise->name,
                    'targetSets' => $row->target_sets,
                    'sets' => $row->sets->map->toValue()->all(),
                    'last' => $previous ? [
                        'date' => $previous['date']->toIso8601String(),
                        'workoutName' => $previous['workoutId'] === $session->workout_id ? null : $previous['workoutName'],
                        'sets' => $previous['sets'],
                    ] : null,
                ];
            })->all(),
        ]);
    }

    public function finish(Request $request): RedirectResponse
    {
        if ($session = $this->sessions->active()) {
            $this->sessions->finish($session, $request->boolean('at_last_set'));
        }

        return redirect('/');
    }

    public function discard(): RedirectResponse
    {
        if ($session = $this->sessions->active()) {
            $this->sessions->discard($session);
        }

        return redirect('/');
    }
}
