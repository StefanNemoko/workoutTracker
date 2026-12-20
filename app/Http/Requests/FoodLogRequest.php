<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FoodLogRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'food_id' => ['required', 'integer', 'exists:foods,id'],
            'eaten_on' => ['required', 'date_format:Y-m-d'],
            'grams' => ['required', 'numeric', 'min:0.1', 'max:9999', 'decimal:0,1'],
        ];
    }
}
