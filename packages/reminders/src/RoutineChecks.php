<?php

namespace Joelfrens\HomeAutomation\Reminders;

use Illuminate\Support\Facades\DB;
use Joelfrens\HomeAutomation\Reminders\Models\Event;
use Joelfrens\HomeAutomation\Reminders\Models\RoutineCheck;
use Joelfrens\HomeAutomation\Reminders\Models\RoutineItem;

/**
 * Ticking things off. A tick belongs to one item, one child and one day, so tomorrow starts
 * with an empty list by itself, and past days stay as history.
 */
class RoutineChecks
{
    /** Tick or untick; returns the new state (true = ticked). */
    public function toggle(string $key, ?int $childId, string $date, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($key, $childId, $date, $userId) {
            $existing = RoutineCheck::query()
                ->where('item_key', $key)
                ->whereDate('date', $date)
                ->when($childId === null, fn ($q) => $q->whereNull('child_id'), fn ($q) => $q->where('child_id', $childId))
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $existing->delete();

                return false;
            }

            RoutineCheck::create(['item_key' => $key, 'child_id' => $childId, 'date' => $date, 'checked_by' => $userId]);

            return true;
        });
    }

    /** "item:12" must be a routine item, "event:5" an event that needs something. */
    public function isValidKey(string $key): bool
    {
        if (preg_match('/^item:(\d+)$/', $key, $m)) {
            return RoutineItem::query()->whereKey((int) $m[1])->exists();
        }

        if (preg_match('/^event:(\d+)$/', $key, $m)) {
            return Event::query()->whereKey((int) $m[1])->whereNotNull('needs')->exists();
        }

        return false;
    }
}
