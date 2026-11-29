<?php

namespace Joelfrens\HomeAutomation\Reminders\Tests;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Joelfrens\HomeAutomation\Reminders\Contracts\Weather;
use Joelfrens\HomeAutomation\Reminders\Models\Child;
use Joelfrens\HomeAutomation\Reminders\Models\DayOff;
use Joelfrens\HomeAutomation\Reminders\Models\Event;
use Joelfrens\HomeAutomation\Reminders\Models\Routine;
use Joelfrens\HomeAutomation\Reminders\RoutineBoard;
use Joelfrens\HomeAutomation\Reminders\RoutineChecks;
use Joelfrens\HomeAutomation\Reminders\RoutinePlanner;
use Joelfrens\HomeAutomation\Reminders\Weather\WeatherOutlook;

class RoutineBoardTest extends TestCase
{
    /** The weather the next board will see (null = unknown). */
    private ?WeatherOutlook $outlook = null;

    /** @var list<array{0: CarbonInterface, 1: CarbonInterface}> windows the board asked about */
    private array $asked = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(Weather::class, new class($this) implements Weather
        {
            public function __construct(private RoutineBoardTest $test) {}

            public function outlook(CarbonInterface $from, CarbonInterface $to): ?WeatherOutlook
            {
                return $this->test->weatherFor($from, $to);
            }
        });
    }

    public function weatherFor(CarbonInterface $from, CarbonInterface $to): ?WeatherOutlook
    {
        $this->asked[] = [$from, $to];

        return $this->outlook;
    }

    private function board(string $localNow): array
    {
        return $this->app->make(RoutineBoard::class)->at(CarbonImmutable::parse($localNow, 'Europe/London'));
    }

    private function morning(array $items = [], array $extra = []): Routine
    {
        return $this->app->make(RoutinePlanner::class)->create($extra + [
            'name' => 'Leave for school',
            'starts_at' => '07:45',
            'ends_at' => '08:45',
            'days' => [1, 2, 3, 4, 5],
            'items' => $items ?: [['label' => 'Water bottle']],
        ]);
    }

    /** @return list<string> labels in a column */
    private function labels(array $board, int $column = 0): array
    {
        return array_column($board['current']['columns'][$column]['items'], 'label');
    }

    // 2026-11-30 is a Monday.

    public function test_shows_the_routine_whose_window_we_are_in(): void
    {
        $this->morning();

        $board = $this->board('2026-11-30 08:00');

        $this->assertSame('Leave for school', $board['current']['name']);
        $this->assertSame('2026-11-30', $board['current']['date']);
        $this->assertSame('2026-11-30T08:45:00+00:00', $board['current']['endsAtIso']);
        $this->assertSame(['Water bottle'], $this->labels($board));
    }

    public function test_moves_on_at_the_end_time_and_says_what_is_next(): void
    {
        $this->morning();
        $this->app->make(RoutinePlanner::class)->create(['name' => 'Pickup', 'starts_at' => '15:00', 'ends_at' => '15:30', 'days' => [1, 2, 3, 4, 5]]);

        $board = $this->board('2026-11-30 08:45');

        $this->assertNull($board['current']);
        $this->assertSame('Pickup', $board['next']['name']);
        $this->assertTrue($board['next']['isToday']);
    }

    public function test_after_the_last_routine_next_is_the_next_school_day(): void
    {
        $this->morning();

        // Friday evening -> Monday morning
        $board = $this->board('2026-12-04 19:00');

        $this->assertNull($board['current']);
        $this->assertSame('2026-12-07', $board['next']['date']);
        $this->assertFalse($board['next']['isToday']);
    }

    public function test_weekend_has_no_school_routine(): void
    {
        $this->morning();

        $this->assertNull($this->board('2026-12-05 08:00')['current']); // Saturday
    }

    public function test_one_column_per_child_with_child_specific_items(): void
    {
        $maya = Child::create(['name' => 'Maya', 'colour' => 'rose']);
        Child::create(['name' => 'Arun', 'colour' => 'sky']);
        $this->morning([['label' => 'Water bottle'], ['label' => 'Glasses', 'child_id' => $maya->id]]);

        $board = $this->board('2026-11-30 08:00');

        $this->assertSame('Arun', $board['current']['columns'][0]['child']['name']);
        $this->assertSame(['Water bottle'], $this->labels($board, 0));
        $this->assertSame('Maya', $board['current']['columns'][1]['child']['name']);
        $this->assertSame(['Water bottle', 'Glasses'], $this->labels($board, 1));
    }

    public function test_cold_weather_items_only_when_below_the_limit(): void
    {
        $this->morning([['label' => 'Water bottle'], ['label' => 'Gloves', 'condition' => ['below' => 5]]]);

        $this->outlook = new WeatherOutlook(3.2, 4.0, 10);
        $cold = $this->board('2026-11-30 08:00');
        $this->assertSame(['Water bottle', 'Gloves'], $this->labels($cold));
        $this->assertSame('3 °C', $cold['current']['columns'][0]['items'][1]['detail']);
        $this->assertSame(3.2, $cold['current']['weather']['minTemperature']);

        $this->outlook = new WeatherOutlook(6.0, 8.0, 10);
        $this->assertSame(['Water bottle'], $this->labels($this->board('2026-11-30 08:00')));
    }

    public function test_weather_is_asked_for_the_routine_window(): void
    {
        $this->morning();

        $this->board('2026-11-30 08:00');

        $this->assertSame('2026-11-30 07:45', $this->asked[0][0]->setTimezone('Europe/London')->format('Y-m-d H:i'));
        $this->assertSame('2026-11-30 08:45', $this->asked[0][1]->setTimezone('Europe/London')->format('Y-m-d H:i'));
    }

    public function test_rain_and_hot_conditions(): void
    {
        $this->morning([
            ['label' => 'Umbrella', 'condition' => ['rain' => 50]],
            ['label' => 'Sun cream', 'condition' => ['above' => 22]],
        ]);

        $this->outlook = new WeatherOutlook(18.0, 25.0, 60);
        $board = $this->board('2026-11-30 08:00');

        $this->assertSame(['Umbrella', 'Sun cream'], $this->labels($board));
        $this->assertSame('rain 60%', $board['current']['columns'][0]['items'][0]['detail']);
    }

    public function test_unknown_weather_keeps_the_item_with_a_hint(): void
    {
        $this->morning([['label' => 'Gloves', 'condition' => ['below' => 5]]]);
        $this->outlook = null;

        $item = $this->board('2026-11-30 08:00')['current']['columns'][0]['items'][0];

        $this->assertSame('Gloves', $item['label']);
        $this->assertTrue($item['weatherUnknown']);
        $this->assertSame('check the weather', $item['detail']);
    }

    public function test_weekday_condition(): void
    {
        $this->morning([['label' => 'Water bottle'], ['label' => 'PE kit', 'condition' => ['days' => [2]]]]);

        $this->assertSame(['Water bottle'], $this->labels($this->board('2026-11-30 08:00'))); // Monday
        $this->assertSame(['Water bottle', 'PE kit'], $this->labels($this->board('2026-12-01 08:00'))); // Tuesday
    }

    public function test_days_off_hide_school_routines_for_that_child_or_everyone(): void
    {
        $maya = Child::create(['name' => 'Maya', 'colour' => 'rose']);
        Child::create(['name' => 'Arun', 'colour' => 'sky']);
        $this->morning();
        $this->app->make(RoutinePlanner::class)->create([
            'name' => 'Bedtime', 'starts_at' => '20:00', 'ends_at' => '20:45', 'days' => [1, 2, 3, 4, 5, 6, 7], 'school_day' => false,
        ]);

        DayOff::create(['date' => '2026-11-30', 'child_id' => $maya->id, 'reason' => 'Dentist']);
        $board = $this->board('2026-11-30 08:00');
        $this->assertCount(1, $board['current']['columns']);
        $this->assertSame('Arun', $board['current']['columns'][0]['child']['name']);

        DayOff::create(['date' => '2026-12-01', 'child_id' => null, 'reason' => 'INSET day']);
        $this->assertNull($this->board('2026-12-01 08:00')['current']);
        $this->assertSame('Bedtime', $this->board('2026-12-01 20:10')['current']['name']); // not a school routine
    }

    public function test_event_needs_join_the_first_routine_of_the_day(): void
    {
        $maya = Child::create(['name' => 'Maya', 'colour' => 'rose']);
        $this->morning();
        Event::create([
            'title' => 'Science museum trip', 'child_id' => $maya->id, 'needs' => 'Packed lunch, £5',
            'starts_at' => CarbonImmutable::parse('2026-11-30 09:00', 'Europe/London')->utc(), 'all_day' => false,
        ]);
        Event::create([
            'title' => 'Next week', 'needs' => 'Not today',
            'starts_at' => CarbonImmutable::parse('2026-12-07 09:00', 'Europe/London')->utc(),
        ]);

        $items = $this->board('2026-11-30 08:00')['current']['columns'][0]['items'];

        $this->assertSame(['Water bottle', 'Packed lunch, £5'], array_column($items, 'label'));
        $this->assertSame('Science museum trip', $items[1]['detail']);
        $this->assertStringStartsWith('event:', $items[1]['key']);
    }

    public function test_ticks_are_per_child_and_per_day(): void
    {
        $maya = Child::create(['name' => 'Maya', 'colour' => 'rose']);
        Child::create(['name' => 'Arun', 'colour' => 'sky']);
        $routine = $this->morning();
        $key = 'item:'.$routine->items->first()->id;
        $checks = $this->app->make(RoutineChecks::class);

        $this->assertTrue($checks->toggle($key, $maya->id, '2026-11-30'));

        $board = $this->board('2026-11-30 08:00');
        $this->assertFalse($board['current']['columns'][0]['items'][0]['checked']); // Arun
        $this->assertTrue($board['current']['columns'][1]['items'][0]['checked']);  // Maya
        $this->assertSame(1, $board['current']['columns'][1]['done']);

        // Next day: a fresh list
        $this->assertFalse($this->board('2026-12-01 08:00')['current']['columns'][1]['items'][0]['checked']);

        // Toggle again = untick
        $this->assertFalse($checks->toggle($key, $maya->id, '2026-11-30'));
        $this->assertFalse($this->board('2026-11-30 08:00')['current']['columns'][1]['items'][0]['checked']);
    }

    public function test_evening_prep_previews_the_next_school_morning(): void
    {
        $this->morning([['label' => 'Water bottle'], ['label' => 'Gloves', 'condition' => ['below' => 5]]]);
        $this->app->make(RoutinePlanner::class)->create([
            'name' => 'Evening prep', 'starts_at' => '19:00', 'ends_at' => '20:00', 'days' => [7, 1, 2, 3, 4],
            'prepares_next_morning' => true, 'items' => [['label' => 'Pack school bag']],
        ]);
        $this->outlook = new WeatherOutlook(2.0, 3.0, 0);

        // Sunday evening -> Monday's list
        $board = $this->board('2026-11-29 19:30');

        $this->assertSame('Evening prep', $board['current']['name']);
        $this->assertSame('2026-11-30', $board['current']['tomorrow']['date']);
        $this->assertSame('Leave for school', $board['current']['tomorrow']['routine']['name']);
        $this->assertSame(['Water bottle', 'Gloves'], array_column($board['current']['tomorrow']['routine']['columns'][0]['items'], 'label'));
    }

    public function test_clock_change_day_uses_local_time(): void
    {
        $this->morning();

        // 29 March 2027: first Monday of British Summer Time, 08:00 local = 07:00 UTC
        $board = $this->app->make(RoutineBoard::class)->at(CarbonImmutable::parse('2027-03-29 07:00', 'UTC'));

        $this->assertSame('Leave for school', $board['current']['name']);
        $this->assertSame('2027-03-29T07:45:00+00:00', $board['current']['endsAtIso']);
    }

    public function test_inactive_routines_are_ignored(): void
    {
        $this->morning(extra: ['active' => false]);

        $board = $this->board('2026-11-30 08:00');

        $this->assertNull($board['current']);
        $this->assertNull($board['next']);
    }

    public function test_starter_routines_are_created_once(): void
    {
        $planner = $this->app->make(RoutinePlanner::class);

        $this->assertSame(5, $planner->installStarters());
        $this->assertSame(0, $planner->installStarters());
        $this->assertSame(5, Routine::count());
    }

    public function test_editing_keeps_item_ids_so_ticks_survive(): void
    {
        $routine = $this->morning([['label' => 'Water bottle'], ['label' => 'Coat']]);
        [$bottle, $coat] = $routine->items->all();

        $updated = $this->app->make(RoutinePlanner::class)->update($routine, [
            'name' => 'Leave for school', 'starts_at' => '07:40', 'ends_at' => '08:40', 'days' => [1, 2, 3, 4, 5],
            'items' => [['id' => $bottle->id, 'label' => 'Water bottle (full)'], ['label' => 'Gloves', 'condition' => ['below' => '5', 'days' => []]]],
        ]);

        $this->assertSame($bottle->id, $updated->items[0]->id);
        $this->assertSame('Water bottle (full)', $updated->items[0]->label);
        $this->assertEquals(['below' => 5], $updated->items[1]->condition);
        $this->assertNull($updated->items()->find($coat->id));
    }

    public function test_ticking_only_accepts_known_items(): void
    {
        $routine = $this->morning();
        $checks = $this->app->make(RoutineChecks::class);

        $this->assertTrue($checks->isValidKey('item:'.$routine->items->first()->id));
        $this->assertFalse($checks->isValidKey('item:999'));
        $this->assertFalse($checks->isValidKey('event:1'));
        $this->assertFalse($checks->isValidKey('drop table'));
    }
}
