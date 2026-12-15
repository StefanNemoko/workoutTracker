<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutRequest;
use App\Models\Exercise;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WorkoutController extends Controller
{
    public function index(SessionService $sessions): Response
    {
        $workouts = Workout::withCount('exercises')
            ->withMax(['sessions as last_done_at' => fn ($query) => $query->whereNotNull('finished_at')], 'finished_at')
            ->get()
            // Never-done first, then the one done longest ago; it is probably next.
            ->sortBy([
                fn (Workout $a, Workout $b) => ($a->last_done_at !== null) <=> ($b->last_done_at !== null),
                fn (Workout $a, Workout $b) => $a->last_done_at <=> $b->last_done_at,
                fn (Workout $a, Workout $b) => strcasecmp($a->name, $b->name),
            ]);

        $active = $sessions->active();

        return Inertia::render('Workouts/Index', [
            'workouts' => $workouts->values()->map(fn (Workout $workout) => [
                'id' => $workout->id,
                'name' => $workout->name,
                'exerciseCount' => $workout->exercises_count,
                'lastDoneAt' => $workout->last_done_at ? Carbon::parse($workout->last_done_at)->toIso8601String() : null,
            ])->all(),
            'active' => $active ? [
                'workoutName' => $active->workout_name,
                'startedAt' => $active->started_at->toIso8601String(),
            ] : null,
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(WorkoutRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $this->saveExercises(Workout::create(['name' => $request->validated('name')]), $request);
        });

        return redirect('/');
    }

    public function edit(Workout $workout): Response
    {
        return $this->form($workout);
    }

    public function update(WorkoutRequest $request, Workout $workout): RedirectResponse
    {
        DB::transaction(function () use ($request, $workout) {
            $workout->update(['name' => $request->validated('name')]);
            $workout->exercises()->delete();
            $this->saveExercises($workout, $request);
        });

        return redirect('/');
    }

    public function destroy(Workout $workout): RedirectResponse
    {
        $workout->delete();

        return redirect('/');
    }

    private function saveExercises(Workout $workout, WorkoutRequest $request): void
    {
        foreach ($request->validated('exercises') as $position => $row) {
            $workout->exercises()->create([
                'exercise_id' => $row['exercise_id'],
                'position' => $position,
                'target_sets' => $row['target_sets'],
            ]);
        }
    }

    private function form(?Workout $workout): Response
    {
        return Inertia::render('Workouts/Form', [
            'workout' => $workout ? [
                'id' => $workout->id,
                'name' => $workout->name,
                'exercises' => $workout->exercises()->with('exercise')->get()
                    ->map(fn (WorkoutExercise $row) => [
                        'exerciseId' => $row->exercise_id,
                        'name' => $row->exercise->name,
                        'targetSets' => $row->target_sets,
                    ])->all(),
            ] : null,
            'exercises' => Exercise::available()->orderBy('name')->get()
                ->map(fn (Exercise $exercise) => $exercise->toPayload())->all(),
        ]);
    }
}
