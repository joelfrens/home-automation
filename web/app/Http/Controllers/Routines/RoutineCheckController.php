<?php

namespace App\Http\Controllers\Routines;

use App\Events\RoutineChecked;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Joelfrens\HomeAutomation\Reminders\RoutineChecks;
use Throwable;

/** Tick / untick an item on the "Now" widget. */
class RoutineCheckController extends Controller
{
    public function __invoke(Request $request, RoutineChecks $checks): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:40', function (string $attribute, mixed $value, \Closure $fail) use ($checks) {
                if (! is_string($value) || ! $checks->isValidKey($value)) {
                    $fail('That item no longer exists.');
                }
            }],
            'child_id' => ['nullable', 'integer', Rule::exists('children', 'id')],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $childId = isset($data['child_id']) ? (int) $data['child_id'] : null;
        $checked = $checks->toggle($data['key'], $childId, $data['date'], $request->user()?->id);

        try {
            RoutineChecked::dispatch($data['key'], $childId, $data['date'], $checked);
        } catch (Throwable $e) {
            // Reverb down: this screen is still right, others catch up on their next refresh.
            Log::warning('Could not broadcast RoutineChecked', ['error' => $e->getMessage()]);
        }

        return back();
    }
}
