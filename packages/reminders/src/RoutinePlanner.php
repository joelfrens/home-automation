<?php

namespace Joelfrens\HomeAutomation\Reminders;

use Illuminate\Support\Facades\DB;
use Joelfrens\HomeAutomation\Reminders\Models\Routine;

/**
 * Saves routines with their checklist in one go, and sets up a sensible starter set.
 *
 * @phpstan-type ItemInput array{id?: int|null, label: string, child_id?: int|null, condition?: array{days?: list<int>, below?: int|float, above?: int|float, rain?: int}|null}
 * @phpstan-type RoutineInput array{name: string, child_id?: int|null, starts_at: string, ends_at: string, days: list<int>, school_day?: bool, prepares_next_morning?: bool, active?: bool, items?: list<ItemInput>}
 */
class RoutinePlanner
{
    /** @param RoutineInput $input */
    public function create(array $input): Routine
    {
        return DB::transaction(function () use ($input) {
            $routine = Routine::create($this->attributes($input) + ['sort' => (int) Routine::query()->max('sort') + 1]);
            $this->syncItems($routine, $input['items'] ?? []);

            return $routine->load('items');
        });
    }

    /**
     * Items keep their id when edited (so today's ticks stay), new ones are added, missing ones removed.
     *
     * @param  RoutineInput  $input
     */
    public function update(Routine $routine, array $input): Routine
    {
        return DB::transaction(function () use ($routine, $input) {
            $routine->update($this->attributes($input));
            $this->syncItems($routine, $input['items'] ?? []);

            return $routine->load('items');
        });
    }

    /** Creates a typical school-day set, only if there are no routines yet. Returns how many were made. */
    public function installStarters(): int
    {
        if (Routine::query()->exists()) {
            return 0;
        }

        $weekdays = [1, 2, 3, 4, 5];
        $starters = [
            ['name' => 'Leave for school', 'starts_at' => '07:45', 'ends_at' => '08:45', 'items' => [
                ['label' => 'Water bottle'],
                ['label' => 'Tiffin / lunch box'],
                ['label' => 'Book bag'],
                ['label' => 'Coat'],
                ['label' => 'Hat and gloves', 'condition' => ['below' => 5]],
                ['label' => 'Raincoat or umbrella', 'condition' => ['rain' => 50]],
                ['label' => 'Sun hat and sun cream', 'condition' => ['above' => 22]],
            ]],
            ['name' => 'Pickup', 'starts_at' => '15:00', 'ends_at' => '15:30', 'items' => [
                ['label' => 'Bring snack and water'],
            ]],
            ['name' => 'After school', 'starts_at' => '15:30', 'ends_at' => '18:00', 'items' => [
                ['label' => 'Unpack lunch box'],
                ['label' => 'Homework'],
                ['label' => 'Reading'],
            ]],
            ['name' => 'Evening prep', 'starts_at' => '19:00', 'ends_at' => '20:00', 'prepares_next_morning' => true, 'days' => [7, 1, 2, 3, 4], 'items' => [
                ['label' => 'Pack school bag'],
                ['label' => 'Uniform ready'],
            ]],
            ['name' => 'Bedtime', 'starts_at' => '20:00', 'ends_at' => '20:45', 'school_day' => false, 'days' => [1, 2, 3, 4, 5, 6, 7], 'items' => [
                ['label' => 'Brush teeth'],
                ['label' => 'Screens off'],
            ]],
        ];

        foreach ($starters as $starter) {
            $this->create($starter + ['days' => $weekdays]);
        }

        return count($starters);
    }

    /**
     * @param  RoutineInput  $input
     * @return array<string, mixed>
     */
    private function attributes(array $input): array
    {
        return [
            'name' => $input['name'],
            'child_id' => $input['child_id'] ?? null,
            'starts_at' => $input['starts_at'],
            'ends_at' => $input['ends_at'],
            'days' => array_values(array_unique(array_map('intval', $input['days']))),
            'school_day' => $input['school_day'] ?? true,
            'prepares_next_morning' => $input['prepares_next_morning'] ?? false,
            'active' => $input['active'] ?? true,
        ];
    }

    /** @param list<ItemInput> $items */
    private function syncItems(Routine $routine, array $items): void
    {
        $keep = [];

        foreach (array_values($items) as $sort => $input) {
            $attributes = [
                'label' => $input['label'],
                'child_id' => $input['child_id'] ?? null,
                'condition' => $this->cleanCondition($input['condition'] ?? null),
                'sort' => $sort,
            ];

            $existing = isset($input['id']) ? $routine->items()->whereKey($input['id'])->first() : null;

            if ($existing !== null) {
                $existing->update($attributes);
                $keep[] = $existing->id;
            } else {
                $keep[] = $routine->items()->create($attributes)->id;
            }
        }

        $routine->items()->whereNotIn('id', $keep)->delete();
    }

    /**
     * Keep only the known condition keys, as numbers; an empty condition is stored as null.
     *
     * @param  array<string, mixed>|null  $condition
     * @return array<string, mixed>|null
     */
    private function cleanCondition(?array $condition): ?array
    {
        if ($condition === null) {
            return null;
        }

        $clean = [];

        if (! empty($condition['days']) && is_array($condition['days'])) {
            $clean['days'] = array_values(array_unique(array_map('intval', $condition['days'])));
        }

        foreach (['below', 'above'] as $key) {
            if (isset($condition[$key]) && is_numeric($condition[$key])) {
                $clean[$key] = (float) $condition[$key];
            }
        }

        if (isset($condition['rain']) && is_numeric($condition['rain'])) {
            $clean['rain'] = (int) $condition['rain'];
        }

        return $clean === [] ? null : $clean;
    }
}
