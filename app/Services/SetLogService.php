<?php

namespace App\Services;

use App\Models\SessionExercise;

class SetLogService
{
    /**
     * Saves a set. Saving the same set number again updates it, so retries are safe.
     * A weight of 0 is stored as bodyweight.
     *
     * @return array{number: int, weight: ?float, reps: int}
     */
    public function save(SessionExercise $sessionExercise, int $number, ?float $weight, int $reps): array
    {
        $set = $sessionExercise->sets()->updateOrCreate(
            ['set_number' => $number],
            ['reps' => $reps, 'weight' => $weight > 0 ? $weight : null],
        );

        return $set->toValue();
    }

    public function delete(SessionExercise $sessionExercise, int $number): void
    {
        $sessionExercise->sets()->where('set_number', $number)->delete();
    }
}
