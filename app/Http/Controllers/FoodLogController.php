<?php

namespace App\Http\Controllers;

use App\Models\FoodLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FoodLogController extends Controller
{
    /**
     * Saves what was eaten. The phone picks the id, so saving again updates it and retries are safe.
     */
    public function update(Request $request, string $uuid): Response
    {
        $data = $request->validate([
            'food_id' => ['required', 'integer', 'exists:foods,id'],
            'eaten_on' => ['required', 'date_format:Y-m-d'],
            'grams' => ['required', 'numeric', 'min:0.1', 'max:9999', 'decimal:0,1'],
        ]);

        FoodLog::updateOrCreate(['uuid' => $uuid], $data);

        return response()->noContent();
    }

    public function destroy(string $uuid): Response
    {
        FoodLog::where('uuid', $uuid)->delete();

        return response()->noContent();
    }
}
