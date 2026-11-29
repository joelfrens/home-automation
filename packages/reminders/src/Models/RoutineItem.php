<?php

namespace Joelfrens\HomeAutomation\Reminders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line on a routine's checklist, e.g. "Gloves" only when it's below 5 °C.
 *
 * @property int $id
 * @property int $routine_id
 * @property string $label
 * @property int|null $child_id only for this child (null = every child of the routine)
 * @property array{days?: list<int>, below?: int|float, above?: int|float, rain?: int}|null $condition
 * @property int $sort
 * @property-read Routine $routine
 */
class RoutineItem extends Model
{
    protected $fillable = ['routine_id', 'label', 'child_id', 'condition', 'sort'];

    protected function casts(): array
    {
        return ['condition' => 'array'];
    }

    /** @return BelongsTo<Routine, $this> */
    public function routine(): BelongsTo
    {
        return $this->belongsTo(Routine::class);
    }
}
