<?php

namespace App\Http\Requests;

use App\Models\Exercise;
use App\Models\Workout;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class WorkoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workout = $this->route('workout');
        $alreadyIn = $workout instanceof Workout
            ? $workout->exercises()->pluck('exercise_id')->all()
            : [];

        return [
            'name' => ['required', 'string', 'max:80'],
            'exercises' => ['required', 'array', 'min:1', 'max:30'],
            'exercises.*.exercise_id' => ['required', 'integer', 'distinct', function (string $attribute, mixed $id, Closure $fail) use ($alreadyIn) {
                $exercise = Exercise::find($id);
                if (! $exercise) {
                    $fail('This exercise no longer exists.');
                } elseif ($exercise->archived_at && ! in_array($exercise->id, $alreadyIn, true)) {
                    $fail("{$exercise->name} is archived.");
                }
            }],
            'exercises.*.target_sets' => ['required', 'integer', 'between:1,20'],
        ];
    }

    public function messages(): array
    {
        return [
            'exercises.required' => 'Add at least one exercise.',
            'exercises.min' => 'Add at least one exercise.',
            'exercises.*.exercise_id.distinct' => 'Each exercise can be in a workout once.',
            'exercises.*.target_sets.between' => 'Choose between 1 and 20 sets.',
        ];
    }
}
