<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutRequest;
use App\Models\Workout;
use App\Services\SessionService;
use App\Services\WorkoutService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WorkoutController extends Controller
{
    public function __construct(private WorkoutService $workouts) {}

    public function index(SessionService $sessions): Response
    {
        return Inertia::render('Workouts/Index', [
            'workouts' => $this->workouts->list(),
            'active' => $sessions->activeSummary(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Workouts/Form', [
            'workout' => null,
            'exercises' => $this->workouts->choosableExercises(),
        ]);
    }

    public function store(WorkoutRequest $request): RedirectResponse
    {
        $this->workouts->create($request->validated('name'), $request->validated('exercises'));

        return redirect('/');
    }

    public function edit(Workout $workout): Response
    {
        return Inertia::render('Workouts/Form', [
            'workout' => $this->workouts->details($workout),
            'exercises' => $this->workouts->choosableExercises(),
        ]);
    }

    public function update(WorkoutRequest $request, Workout $workout): RedirectResponse
    {
        $this->workouts->update($workout, $request->validated('name'), $request->validated('exercises'));

        return redirect('/');
    }

    public function destroy(Workout $workout): RedirectResponse
    {
        $this->workouts->delete($workout);

        return redirect('/');
    }
}
