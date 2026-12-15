<?php

namespace App\Models;

use App\Enums\MuscleGroup;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'muscle_group', 'subgroup', 'is_custom', 'archived_at'])]
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'muscle_group' => MuscleGroup::class,
            'is_custom' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /** Exercises that are not archived. */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * The shape the React pages use.
     *
     * @return array{id: int, name: string, muscleGroup: string, subgroup: ?string, isCustom: bool, best: ?string}
     */
    public function toPayload(?string $best = null): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'muscleGroup' => $this->muscle_group->value,
            'subgroup' => $this->subgroup,
            'isCustom' => $this->is_custom,
            'best' => $best,
        ];
    }
}
