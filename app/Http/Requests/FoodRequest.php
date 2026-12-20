<?php

namespace App\Http\Requests;

use App\Rules\Barcode;
use Illuminate\Foundation\Http\FormRequest;

/** A food's values per 100 g. A new food also needs its barcode; a correction keeps the barcode it has. */
class FoodRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $gramsPer100g = ['nullable', 'numeric', 'between:0,100', 'decimal:0,1'];

        return [
            ...($this->route('food') ? [] : ['barcode' => ['required', new Barcode]]),
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'kcal' => ['required', 'numeric', 'between:0,900', 'decimal:0,1'],
            'protein' => $gramsPer100g,
            'carbs' => $gramsPer100g,
            'fat' => $gramsPer100g,
        ];
    }
}
