<?php

namespace App\Http\Requests;

use App\Enums\MuscleGroup;
use App\Models\Exercise;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exercise = $this->route('exercise');

        return ! $exercise instanceof Exercise || $exercise->is_custom;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'subgroup' => $this->filled('subgroup') ? $this->input('subgroup') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $group = MuscleGroup::tryFrom((string) $this->input('muscle_group'));
        $ignore = $this->route('exercise')?->id;

        return [
            'name' => ['required', 'string', 'max:80', function (string $attribute, string $exerciseName, Closure $fail) use ($ignore) {
                $taken = Exercise::available()
                    ->whereRaw('lower(name) = ?', [mb_strtolower($exerciseName)])
                    ->when($ignore, fn ($query) => $query->whereKeyNot($ignore))
                    ->exists();
                if ($taken) {
                    $fail('There is already an exercise with this name.');
                }
            }],
            'muscle_group' => ['required', Rule::enum(MuscleGroup::class)],
            'subgroup' => $group && $group->subgroups() !== []
                ? ['required', Rule::in($group->subgroups())]
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'subgroup.required' => 'Choose a subgroup.',
            'subgroup.in' => 'Choose a subgroup from this muscle group.',
            'subgroup.prohibited' => 'This muscle group has no subgroups.',
        ];
    }
}
