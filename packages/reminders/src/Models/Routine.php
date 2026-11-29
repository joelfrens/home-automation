<?php

namespace Joelfrens\HomeAutomation\Reminders\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A daily checklist with a time window, e.g. "Leave for school", 07:45–08:45, Monday–Friday.
 *
 * @property int $id
 * @property string $name
 * @property int|null $child_id null = everyone
 * @property string $starts_at "HH:MM" household time
 * @property string $ends_at "HH:MM" household time
 * @property list<int> $days ISO weekdays (1 = Monday)
 * @property bool $school_day
 * @property bool $prepares_next_morning
 * @property int $sort
 * @property bool $active
 * @property-read Child|null $child
 * @property-read Collection<int, RoutineItem> $items
 */
class Routine extends Model
{
    protected $fillable = [
        'name', 'child_id', 'starts_at', 'ends_at', 'days', 'school_day', 'prepares_next_morning', 'sort', 'active',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'school_day' => 'boolean',
            'prepares_next_morning' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Child, $this> */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /** @return HasMany<RoutineItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(RoutineItem::class)->orderBy('sort')->orderBy('id');
    }
}
