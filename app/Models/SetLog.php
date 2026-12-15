<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['set_number', 'reps', 'weight'])]
class SetLog extends Model
{
    protected function casts(): array
    {
        return [
            'set_number' => 'integer',
            'reps' => 'integer',
            'weight' => 'float',
        ];
    }

    /** @return BelongsTo<SessionExercise, $this> */
    public function sessionExercise(): BelongsTo
    {
        return $this->belongsTo(SessionExercise::class);
    }

    /**
     * @return array{number: int, weight: ?float, reps: int}
     */
    public function toValue(): array
    {
        return ['number' => $this->set_number, 'weight' => $this->weight, 'reps' => $this->reps];
    }
}
