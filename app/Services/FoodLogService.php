<?php

namespace App\Services;

use App\Models\FoodLog;

class FoodLogService
{
    /**
     * What was eaten on a calendar day of the phone, in the order it was added.
     *
     * @return list<array{uuid: string, grams: float, food: array<string, mixed>}>
     */
    public function day(string $date): array
    {
        return FoodLog::with('food')->where('eaten_on', $date)->orderBy('id')->get()
            ->map(fn (FoodLog $foodLog) => ['uuid' => $foodLog->uuid, 'grams' => $foodLog->grams, 'food' => $foodLog->food->toPayload()])
            ->all();
    }

    /**
     * The phone picks the id, so saving again updates the entry and retries are safe.
     *
     * @param  array{food_id: int, eaten_on: string, grams: float}  $entryValues
     */
    public function save(string $uuid, array $entryValues): void
    {
        FoodLog::updateOrCreate(['uuid' => $uuid], $entryValues);
    }

    public function delete(string $uuid): void
    {
        FoodLog::where('uuid', $uuid)->delete();
    }
}
