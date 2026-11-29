<?php

namespace Joelfrens\HomeAutomation\Reminders\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A ticked item: "item:12" (or "event:5" for something an event needs) for a child on a date.
 *
 * @property int $id
 * @property string $item_key
 * @property int|null $child_id
 * @property string $date Y-m-d, household date
 * @property int|null $checked_by
 */
class RoutineCheck extends Model
{
    protected $fillable = ['item_key', 'child_id', 'date', 'checked_by'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }
}
