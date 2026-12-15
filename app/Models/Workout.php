<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name'])]
class Workout extends Model
{
    use SoftDeletes;

    /** @return HasMany<WorkoutExercise, $this> */
    public function exercises(): HasMany
    {
        return $this->hasMany(WorkoutExercise::class)->orderBy('position');
    }

    /** @return HasMany<WorkoutSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(WorkoutSession::class);
    }
}
