<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetLogRequest;
use App\Models\SessionExercise;
use App\Services\SetLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SetLogController extends Controller
{
    public function __construct(private SetLogService $sets) {}

    public function update(SetLogRequest $request, SessionExercise $sessionExercise, int $number): JsonResponse
    {
        $weight = $request->validated('weight');

        return response()->json($this->sets->save(
            $sessionExercise,
            $number,
            $weight === null ? null : (float) $weight,
            (int) $request->validated('reps'),
        ));
    }

    public function destroy(SessionExercise $sessionExercise, int $number): Response
    {
        $this->sets->delete($sessionExercise, $number);

        return response()->noContent();
    }
}
