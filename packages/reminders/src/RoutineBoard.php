<?php

namespace Joelfrens\HomeAutomation\Reminders;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Joelfrens\HomeAutomation\Reminders\Contracts\Weather;
use Joelfrens\HomeAutomation\Reminders\Models\Child;
use Joelfrens\HomeAutomation\Reminders\Models\DayOff;
use Joelfrens\HomeAutomation\Reminders\Models\Event;
use Joelfrens\HomeAutomation\Reminders\Models\Routine;
use Joelfrens\HomeAutomation\Reminders\Models\RoutineCheck;
use Joelfrens\HomeAutomation\Reminders\Models\RoutineItem;
use Joelfrens\HomeAutomation\Reminders\Weather\WeatherOutlook;

/**
 * Works out what the "Now" widget shows: the routine whose time window we're in (with its
 * checklist for each child, filtered by weather and weekday, and what's already ticked),
 * and which routine comes next. Switching is purely by time: at a routine's end time the
 * widget moves on.
 *
 * - Days: a routine runs on its weekdays; "school day" routines are hidden on days off.
 * - Children: an "everyone" routine shows one column per child (child-specific items only in
 *   that child's column); with no children set up, one "everyone" column.
 * - Events: things an event needs that day (e.g. "packed lunch" for a trip) are added to the
 *   day's first routine, so they're on the morning list.
 * - Evening prep: a routine marked "prepares next morning" also previews the next day's first
 *   routine, so bags can be packed the night before.
 *
 * @phpstan-type ItemView array{key: string, label: string, detail: string|null, checked: bool, weatherUnknown: bool}
 * @phpstan-type ColumnView array{child: array{id: int, name: string, colour: string}|null, items: list<ItemView>, done: int, total: int}
 * @phpstan-type WeatherView array{minTemperature: float, maxTemperature: float, rainChance: int}
 * @phpstan-type RoutineView array{id: int, name: string, date: string, startsAt: string, endsAt: string, endsAtIso: string, weather: WeatherView|null, columns: list<ColumnView>, tomorrow: array<string, mixed>|null}
 * @phpstan-type NextView array{id: int, name: string, date: string, startsAt: string, startsAtIso: string, isToday: bool}
 */
class RoutineBoard
{
    /** @var Collection<int, Routine>|null */
    private ?Collection $routines = null;

    /** @var Collection<int, Child>|null */
    private ?Collection $children = null;

    public function __construct(
        private readonly string $timezone,
        private readonly Weather $weather,
    ) {}

    /**
     * @return array{current: RoutineView|null, next: NextView|null}
     */
    public function at(?CarbonInterface $now = null): array
    {
        $this->routines = null;
        $this->children = null;

        $now = CarbonImmutable::instance($now ?? CarbonImmutable::now())->setTimezone($this->timezone);
        $today = $now->startOfDay();

        $current = null;

        foreach ($this->routinesOn($today) as $routine) {
            if ($now->gte($this->start($routine, $today)) && $now->lt($this->end($routine, $today))) {
                $current = $routine; // later-starting overlapping routine wins
            }
        }

        return [
            'current' => $current ? $this->present($current, $today) : null,
            'next' => $this->next($now),
        ];
    }

    /** @return NextView|null */
    private function next(CarbonImmutable $now): ?array
    {
        for ($offset = 0; $offset <= 7; $offset++) {
            $day = $now->startOfDay()->addDays($offset);

            foreach ($this->routinesOn($day) as $routine) {
                $start = $this->start($routine, $day);

                if ($start->gt($now)) {
                    return [
                        'id' => $routine->id,
                        'name' => $routine->name,
                        'date' => $day->toDateString(),
                        'startsAt' => $routine->starts_at,
                        'startsAtIso' => $start->utc()->toIso8601String(),
                        'isToday' => $offset === 0,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * @return RoutineView
     */
    private function present(Routine $routine, CarbonImmutable $day, bool $withTomorrow = true): array
    {
        $start = $this->start($routine, $day);
        $end = $this->end($routine, $day);
        $outlook = $this->weather->outlook($start, $end);
        $checked = RoutineCheck::query()
            ->whereDate('date', $day->toDateString())
            ->get()
            ->map(fn (RoutineCheck $check) => $check->item_key.'|'.($check->child_id ?? ''))
            ->flip();

        $isFirstOfDay = $this->routinesOn($day)->first()?->id === $routine->id;
        $needs = $isFirstOfDay ? $this->eventNeeds($day) : new Collection;

        $columns = [];

        foreach ($this->columnsFor($routine, $day) as $child) {
            $items = [];

            foreach ($routine->items as $item) {
                if ($item->child_id !== null && $item->child_id !== $child?->id) {
                    continue;
                }

                $result = $this->evaluate($item, $day, $outlook);

                if ($result === null) {
                    continue;
                }

                $key = "item:{$item->id}";
                $items[] = [
                    'key' => $key,
                    'label' => $item->label,
                    'detail' => $result['detail'],
                    'checked' => $checked->has($key.'|'.($child->id ?? '')),
                    'weatherUnknown' => $result['unknown'],
                ];
            }

            foreach ($needs as $event) {
                if ($child !== null && $event->child_id !== null && $event->child_id !== $child->id) {
                    continue;
                }

                $key = "event:{$event->id}";
                $items[] = [
                    'key' => $key,
                    'label' => (string) $event->needs,
                    'detail' => $event->title,
                    'checked' => $checked->has($key.'|'.($child->id ?? '')),
                    'weatherUnknown' => false,
                ];
            }

            $columns[] = [
                'child' => $child ? ['id' => $child->id, 'name' => $child->name, 'colour' => $child->colour] : null,
                'items' => $items,
                'done' => count(array_filter($items, fn (array $item) => $item['checked'])),
                'total' => count($items),
            ];
        }

        return [
            'id' => $routine->id,
            'name' => $routine->name,
            'date' => $day->toDateString(),
            'startsAt' => $routine->starts_at,
            'endsAt' => $routine->ends_at,
            'endsAtIso' => $end->utc()->toIso8601String(),
            'weather' => $outlook ? [
                'minTemperature' => $outlook->minTemperature,
                'maxTemperature' => $outlook->maxTemperature,
                'rainChance' => $outlook->rainChance,
            ] : null,
            'columns' => $columns,
            'tomorrow' => $withTomorrow && $routine->prepares_next_morning ? $this->tomorrow($day) : null,
        ];
    }

    /**
     * The first routine of the next day that has one (within a week), for packing the night before.
     *
     * @return array{date: string, routine: RoutineView}|null
     */
    private function tomorrow(CarbonImmutable $day): ?array
    {
        for ($offset = 1; $offset <= 7; $offset++) {
            $next = $day->addDays($offset);
            $first = $this->routinesOn($next)->first();

            if ($first !== null) {
                return ['date' => $next->toDateString(), 'routine' => $this->present($first, $next, withTomorrow: false)];
            }
        }

        return null;
    }

    /**
     * Should the item be on the list that day? Null = no. Weather conditions with unknown weather
     * keep the item (better to see "gloves – check the weather" than miss it).
     *
     * @return array{detail: string|null, unknown: bool}|null
     */
    private function evaluate(RoutineItem $item, CarbonImmutable $day, ?WeatherOutlook $outlook): ?array
    {
        $condition = $item->condition ?? [];

        if (isset($condition['days']) && ! in_array($day->dayOfWeekIso, array_map('intval', $condition['days']), true)) {
            return null;
        }

        $needsWeather = isset($condition['below']) || isset($condition['above']) || isset($condition['rain']);

        if (! $needsWeather) {
            return ['detail' => null, 'unknown' => false];
        }

        if ($outlook === null) {
            return ['detail' => 'check the weather', 'unknown' => true];
        }

        $details = [];

        if (isset($condition['below'])) {
            if ($outlook->minTemperature >= $condition['below']) {
                return null;
            }
            $details[] = round($outlook->minTemperature).' °C';
        }

        if (isset($condition['above'])) {
            if ($outlook->maxTemperature <= $condition['above']) {
                return null;
            }
            $details[] = round($outlook->maxTemperature).' °C';
        }

        if (isset($condition['rain'])) {
            if ($outlook->rainChance < $condition['rain']) {
                return null;
            }
            $details[] = "rain {$outlook->rainChance}%";
        }

        return ['detail' => implode(', ', $details), 'unknown' => false];
    }

    /**
     * Routines that run on a day, earliest first. A school-day routine with every child off is left out.
     *
     * @return Collection<int, Routine>
     */
    private function routinesOn(CarbonImmutable $day): Collection
    {
        $this->routines ??= Routine::query()
            ->where('active', true)
            ->with(['items', 'child'])
            ->orderBy('starts_at')
            ->orderBy('sort')
            ->get();

        return $this->routines
            ->filter(fn (Routine $routine) => in_array($day->dayOfWeekIso, array_map('intval', $routine->days), true))
            ->filter(fn (Routine $routine) => $this->columnsFor($routine, $day) !== [])
            ->values();
    }

    /**
     * Whose checklists to show: the routine's child, or every child, minus those with a day off.
     * Null = a single "everyone" column (no children set up).
     *
     * @return list<Child|null>
     */
    private function columnsFor(Routine $routine, CarbonImmutable $day): array
    {
        $this->children ??= Child::query()->orderBy('name')->get();

        $off = $routine->school_day
            ? DayOff::query()->whereDate('date', $day->toDateString())->pluck('child_id')
            : collect();
        $everyoneOff = $off->contains(null);

        if ($routine->child !== null) {
            return $everyoneOff || $off->contains($routine->child->id) ? [] : [$routine->child];
        }

        if ($this->children->isEmpty()) {
            return $everyoneOff ? [] : [null];
        }

        return $this->children
            ->reject(fn (Child $child) => $everyoneOff || $off->contains($child->id))
            ->values()
            ->all();
    }

    /** @return Collection<int, Event> events that day which need something brought/worn/paid */
    private function eventNeeds(CarbonImmutable $day): Collection
    {
        return Event::query()
            ->whereNotNull('needs')
            ->where('needs', '!=', '')
            ->where('starts_at', '>=', $day->startOfDay()->utc())
            ->where('starts_at', '<', $day->addDay()->startOfDay()->utc())
            ->orderBy('starts_at')
            ->get();
    }

    private function start(Routine $routine, CarbonImmutable $day): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $day->toDateString().' '.$routine->starts_at, $this->timezone);
    }

    private function end(Routine $routine, CarbonImmutable $day): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $day->toDateString().' '.$routine->ends_at, $this->timezone);
    }
}
