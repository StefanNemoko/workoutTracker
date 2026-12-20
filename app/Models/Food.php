<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Nutrition is per 100 g, or per 100 ml for drinks. */
#[Fillable(['barcode', 'name', 'brand', 'kcal', 'protein', 'carbs', 'fat', 'serving'])]
class Food extends Model
{
    protected $table = 'foods';

    protected function casts(): array
    {
        return [
            'kcal' => 'float',
            'protein' => 'float',
            'carbs' => 'float',
            'fat' => 'float',
            'serving' => 'float',
        ];
    }

    /** @return HasMany<FoodLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(FoodLog::class);
    }

    /**
     * The shape the React pages use.
     *
     * @return array{id: int, barcode: ?string, name: string, brand: ?string, kcal: float, protein: ?float, carbs: ?float, fat: ?float}
     */
    public function toPayload(): array
    {
        return $this->only('id', 'barcode', 'name', 'brand', 'kcal', 'protein', 'carbs', 'fat');
    }
}
