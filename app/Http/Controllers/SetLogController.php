<?php

namespace App\Http\Controllers;

use App\Models\SessionExercise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class SetLogController extends Controller
{
    /**
     * Saves a set. Saving the same set number again updates it, so retries are safe.
     */
    public function update(Request $request, SessionExercise $sessionExercise, int $number): JsonResponse
    {
        $data = Validator::make([...$request->only('weight', 'reps'), 'number' => $number], [
            'number' => ['integer', 'between:1,50'],
            'reps' => ['required', 'integer', 'between:1,999'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
        ])->validate();

        $weight = isset($data['weight']) && (float) $data['weight'] > 0 ? (float) $data['weight'] : null;

        $set = $sessionExercise->sets()->updateOrCreate(
            ['set_number' => $number],
            ['reps' => (int) $data['reps'], 'weight' => $weight],
        );

        return response()->json($set->toValue());
    }

    public function destroy(SessionExercise $sessionExercise, int $number): Response
    {
        $sessionExercise->sets()->where('set_number', $number)->delete();

        return response()->noContent();
    }
}
