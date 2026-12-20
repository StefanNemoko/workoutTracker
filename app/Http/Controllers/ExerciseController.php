<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExerciseRequest;
use App\Models\Exercise;
use App\Services\ExerciseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseController extends Controller
{
    public function __construct(private ExerciseService $exercises) {}

    public function index(): Response
    {
        return Inertia::render('Exercises/Index', ['exercises' => $this->exercises->list()]);
    }

    public function show(Exercise $exercise): Response
    {
        return Inertia::render('Exercises/Show', [
            'exercise' => $exercise->toPayload(),
            ...$this->exercises->history($exercise),
        ]);
    }

    public function store(ExerciseRequest $request): JsonResponse
    {
        return response()->json($this->exercises->create($request->validated())->toPayload(), 201);
    }

    public function update(ExerciseRequest $request, Exercise $exercise): JsonResponse
    {
        return response()->json($this->exercises->update($exercise, $request->validated())->toPayload());
    }

    public function destroy(Exercise $exercise): RedirectResponse
    {
        abort_unless($exercise->is_custom, 403);
        $this->exercises->archive($exercise);

        return redirect('/exercises');
    }
}
