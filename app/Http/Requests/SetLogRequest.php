<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetLogRequest extends FormRequest
{
    /** The set number comes from the URL; it is validated along with the body. */
    protected function prepareForValidation(): void
    {
        $this->merge(['number' => $this->route('number')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'number' => ['integer', 'between:1,50'],
            'reps' => ['required', 'integer', 'between:1,999'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
        ];
    }
}
