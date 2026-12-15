<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExerciseRequest;
use App\Models\Exercise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Exercises/Index', [
            'exercises' => Exercise::available()->orderBy('name')->get()
                ->map(fn (Exercise $exercise) => $exercise->toPayload())
                ->all(),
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
