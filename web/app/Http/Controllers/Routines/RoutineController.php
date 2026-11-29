<?php

namespace App\Http\Controllers\Routines;

use App\Http\Controllers\Controller;
use App\Http\Requests\Routines\RoutineRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Joelfrens\HomeAutomation\Reminders\Models\Child;
use Joelfrens\HomeAutomation\Reminders\Models\DayOff;
use Joelfrens\HomeAutomation\Reminders\Models\Routine;
use Joelfrens\HomeAutomation\Reminders\Models\RoutineItem;
use Joelfrens\HomeAutomation\Reminders\RoutinePlanner;

/**
 * Manage daily routines (packages/reminders does the work): the checklists the dashboard's
 * "Now" widget shows, plus days off.
 *
 * @phpstan-import-type RoutineInput from RoutinePlanner
 */
class RoutineController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('routines/index', [
            'routines' => Routine::query()->with('items')->orderBy('starts_at')->orderBy('sort')->get()
                ->map(fn (Routine $routine) => [
                    'id' => $routine->id,
                    'name' => $routine->name,
                    'child_id' => $routine->child_id,
                    'starts_at' => $routine->starts_at,
                    'ends_at' => $routine->ends_at,
                    'days' => array_map('intval', $routine->days),
                    'school_day' => $routine->school_day,
                    'prepares_next_morning' => $routine->prepares_next_morning,
                    'active' => $routine->active,
                    'items' => $routine->items->map(fn (RoutineItem $item) => [
                        'id' => $item->id,
                        'label' => $item->label,
                        'child_id' => $item->child_id,
                        'condition' => $item->condition,
                    ])->values(),
                ])->values(),
            'children' => Child::query()->orderBy('name')->get(['id', 'name', 'colour']),
            'daysOff' => DayOff::query()->with('child:id,name')
                ->whereDate('date', '>=', now(config('reminders.timezone'))->toDateString())
                ->orderBy('date')->get()
                ->map(fn (DayOff $day) => [
                    'id' => $day->id,
                    'date' => $day->date->toDateString(),
                    'reason' => $day->reason,
                    'child' => $day->child?->name,
                ])->values(),
        ]);
    }

    public function store(RoutineRequest $request, RoutinePlanner $planner): RedirectResponse
    {
        /** @var RoutineInput $input */
        $input = $request->validated();
        $planner->create($input);

        return to_route('routines.index');
    }

    public function update(RoutineRequest $request, Routine $routine, RoutinePlanner $planner): RedirectResponse
    {
        /** @var RoutineInput $input */
        $input = $request->validated();
        $planner->update($routine, $input);

        return to_route('routines.index');
    }

    public function destroy(Routine $routine): RedirectResponse
    {
        $routine->delete();

        return to_route('routines.index');
    }

    /** "Add starter routines": only when there are none yet. */
    public function starters(RoutinePlanner $planner): RedirectResponse
    {
        $planner->installStarters();

        return to_route('routines.index');
    }

    public function storeDayOff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'child_id' => ['nullable', 'integer', Rule::exists('children', 'id')],
            'reason' => ['nullable', 'string', 'max:100'],
        ]);

        DayOff::create($data);

        return to_route('routines.index');
    }

    public function destroyDayOff(DayOff $dayOff): RedirectResponse
    {
        $dayOff->delete();

        return to_route('routines.index');
    }
}
