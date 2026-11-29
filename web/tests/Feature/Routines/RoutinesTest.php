<?php

namespace Tests\Feature\Routines;

use App\Events\RoutineChecked;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Joelfrens\HomeAutomation\Reminders\Models\Child;
use Joelfrens\HomeAutomation\Reminders\Models\DayOff;
use Joelfrens\HomeAutomation\Reminders\Models\Routine;
use Joelfrens\HomeAutomation\Reminders\Models\RoutineCheck;
use Joelfrens\HomeAutomation\Reminders\RoutinePlanner;
use Tests\TestCase;

/**
 * Pages and routes only; the routine logic (windows, weather, days off) is tested in
 * packages/reminders/tests/RoutineBoardTest.php.
 */
class RoutinesTest extends TestCase
{
    use RefreshDatabase;

    private function morning(): Routine
    {
        return app(RoutinePlanner::class)->create([
            'name' => 'Leave for school', 'starts_at' => '07:45', 'ends_at' => '08:45', 'days' => [1, 2, 3, 4, 5],
            'items' => [['label' => 'Water bottle'], ['label' => 'Gloves', 'condition' => ['below' => 5]]],
        ]);
    }

    public function test_guests_cannot_see_or_tick_routines()
    {
        $this->get(route('routines.index'))->assertRedirect(route('login'));
        $this->post(route('routines.checks.toggle'), ['key' => 'item:1', 'date' => '2026-11-30'])->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_the_current_routine_with_the_real_weather_package()
    {
        // Monday 30 Nov 2026, 08:00 in London (= UTC in winter)
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00', 'UTC'));
        config(['weather.latitude' => '51.56', 'weather.longitude' => '-1.78']);
        $hour = now()->startOfHour();
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['time' => now()->getTimestamp(), 'temperature_2m' => 2.0],
            'hourly' => [
                'time' => [$hour->subHour()->getTimestamp(), $hour->getTimestamp()],
                'temperature_2m' => [1.5, 2.5],
                'precipitation_probability' => [0, 10],
            ],
        ])]);
        $this->morning();

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('routines.current.name', 'Leave for school')
                ->where('routines.current.columns.0.items.0.label', 'Water bottle')
                ->where('routines.current.columns.0.items.1.label', 'Gloves') // 1.5 °C < 5 °C
                ->where('routines.current.weather.minTemperature', 1.5));
    }

    public function test_ticking_toggles_and_tells_other_screens()
    {
        Event::fake([RoutineChecked::class]);
        $routine = $this->morning();
        $child = Child::create(['name' => 'Maya', 'colour' => 'rose']);
        $key = 'item:'.$routine->items->first()->id;
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('routines.checks.toggle'), ['key' => $key, 'child_id' => $child->id, 'date' => '2026-11-30'])
            ->assertRedirect();

        $this->assertDatabaseHas('routine_checks', ['item_key' => $key, 'child_id' => $child->id, 'checked_by' => $user->id]);
        Event::assertDispatched(RoutineChecked::class, fn (RoutineChecked $e) => $e->checked && $e->key === $key);

        $this->actingAs($user)->post(route('routines.checks.toggle'), ['key' => $key, 'child_id' => $child->id, 'date' => '2026-11-30']);
        $this->assertSame(0, RoutineCheck::count());
    }

    public function test_ticking_rejects_unknown_items_and_bad_dates()
    {
        $this->actingAs(User::factory()->create())
            ->post(route('routines.checks.toggle'), ['key' => 'item:999', 'date' => 'tomorrow'])
            ->assertSessionHasErrors(['key', 'date']);
    }

    public function test_starter_routines_and_manage_page()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('routines.starters'))->assertRedirect(route('routines.index'));

        $this->actingAs($user)
            ->get(route('routines.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('routines/index')
                ->has('routines', 5)
                ->where('routines.0.name', 'Leave for school')
                ->where('routines.0.items.4.condition', ['below' => 5]));
    }

    public function test_a_routine_can_be_created_updated_and_deleted()
    {
        $user = User::factory()->create();
        $payload = [
            'name' => 'Swimming', 'child_id' => null, 'starts_at' => '16:30', 'ends_at' => '17:00', 'days' => [3],
            'school_day' => false, 'prepares_next_morning' => false, 'active' => true,
            'items' => [['label' => 'Towel', 'child_id' => null, 'condition' => null], ['label' => 'Goggles', 'child_id' => null, 'condition' => ['rain' => 0]]],
        ];

        $this->actingAs($user)->post(route('routines.store'), $payload)->assertRedirect(route('routines.index'));
        $routine = Routine::with('items')->sole();
        $this->assertSame([3], $routine->days);
        $this->assertCount(2, $routine->items);

        $payload['items'] = [['id' => $routine->items[0]->id, 'label' => 'Big towel', 'child_id' => null, 'condition' => null]];
        $this->actingAs($user)->put(route('routines.update', $routine), $payload)->assertRedirect();
        $this->assertSame(['Big towel'], $routine->fresh()->items->pluck('label')->all());

        $this->actingAs($user)->delete(route('routines.destroy', $routine))->assertRedirect();
        $this->assertSame(0, Routine::count());
    }

    public function test_routine_validation()
    {
        $this->actingAs(User::factory()->create())
            ->post(route('routines.store'), [
                'name' => '', 'starts_at' => '09:00', 'ends_at' => '08:00', 'days' => [8],
                'items' => [['label' => '', 'condition' => ['rain' => 150]]],
            ])
            ->assertSessionHasErrors(['name', 'ends_at', 'days.0', 'items.0.label', 'items.0.condition.rain']);
    }

    public function test_days_off_can_be_added_and_removed()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('routines.days-off.store'), ['date' => '2026-12-18', 'reason' => 'INSET day'])->assertRedirect();
        $day = DayOff::sole();
        $this->assertSame('INSET day', $day->reason);

        $this->actingAs($user)->delete(route('routines.days-off.destroy', $day))->assertRedirect();
        $this->assertSame(0, DayOff::count());
    }
}
