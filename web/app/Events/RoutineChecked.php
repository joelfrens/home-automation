<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Someone ticked (or unticked) a routine item. Every other open screen (the Pi, phones)
 * hears it on the private "household" channel and reloads its "Now" widget.
 */
class RoutineChecked implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public readonly string $key,
        public readonly ?int $childId,
        public readonly string $date,
        public readonly bool $checked,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('household');
    }
}
