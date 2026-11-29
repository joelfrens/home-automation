<?php

namespace Joelfrens\HomeAutomation\Reminders\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * No school on this date (INSET day, holiday, illness), for one child or everyone.
 *
 * @property int $id
 * @property CarbonImmutable $date
 * @property int|null $child_id
 * @property string|null $reason
 * @property-read Child|null $child
 */
class DayOff extends Model
{
    protected $table = 'days_off';

    protected $fillable = ['date', 'child_id', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date'];
    }

    /** @return BelongsTo<Child, $this> */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
}
