<?php

namespace App\Http\Requests\Routines;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A routine with its checklist, as the manage page sends it.
 * Times are "HH:MM" in household time; the end must be after the start (same day).
 */
class RoutineRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $time = ['required', 'date_format:H:i'];

        return [
            'name' => ['required', 'string', 'max:100'],
            'child_id' => ['nullable', 'integer', Rule::exists('children', 'id')],
            'starts_at' => $time,
            'ends_at' => [...$time, 'after:starts_at'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
            'school_day' => ['boolean'],
            'prepares_next_morning' => ['boolean'],
            'active' => ['boolean'],
            'items' => ['array', 'max:30'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.label' => ['required', 'string', 'max:100'],
            'items.*.child_id' => ['nullable', 'integer', Rule::exists('children', 'id')],
            'items.*.condition' => ['nullable', 'array'],
            'items.*.condition.days' => ['nullable', 'array'],
            'items.*.condition.days.*' => ['integer', 'between:1,7'],
            'items.*.condition.below' => ['nullable', 'numeric', 'between:-30,45'],
            'items.*.condition.above' => ['nullable', 'numeric', 'between:-30,45'],
            'items.*.condition.rain' => ['nullable', 'integer', 'between:0,100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['ends_at.after' => 'The end time must be after the start time.'];
    }
}
