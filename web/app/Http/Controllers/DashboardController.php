<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Joelfrens\HomeAutomation\Reminders\EventPlanner;
use Joelfrens\HomeAutomation\Reminders\Models\Event;
use Joelfrens\HomeAutomation\Reminders\RoutineBoard;
use Joelfrens\HomeAutomation\Sensors\Range;
use Joelfrens\HomeAutomation\Sensors\SensorReadings;
use Joelfrens\HomeAutomation\Sensors\SensorTypes;
use Joelfrens\HomeAutomation\Weather\Forecast;

/**
 * The home dashboard. All sensor logic lives in the joelfrens/home-automation-sensors
 * package (packages/sensors); this controller only turns the request into package calls
 * and hands the results to the React page. Laravel injects SensorReadings and SensorTypes
 * automatically (dependency injection) because the package registered them.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, SensorReadings $readings, SensorTypes $types, EventPlanner $planner, Forecast $forecast, RoutineBoard $routines): Response
    {
        $range = Range::fromQuery($request->query('range'));

        return Inertia::render('dashboard', [
            'range' => $range->value,
            'metrics' => collect($types->metrics())
                ->map(fn (array $metric, string $key) => ['key' => $key, ...$metric])
                ->values(),
            'thresholds' => [
                'staleAfterSeconds' => config('sensors.stale_after_seconds'),
                'offlineAfterSeconds' => config('sensors.offline_after_seconds'),
            ],
            'latest' => $readings->latestPerRoom(),
            'history' => $readings->history($range),
            'recent' => $readings->recent(),
            // "Coming up" card: the next few school/family events (packages/reminders)
            // "Now" widget: the routine whose time window we're in, per child, and what's next
            'routines' => $routines->at(),
            'upcomingEvents' => $planner->upcoming(limit: 3)->map(fn (Event $e) => $planner->present($e))->values(),
            // "Outside" card (packages/weather). Deferred: the page shows at once and the browser
            // fetches this right after, so a slow weather service never delays the dashboard.
            'weather' => Inertia::defer(fn () => $this->weather($forecast)),
        ]);
    }

    /**
     * @return array{enabled: bool, current: array{temperature: float, time: string}|null, next: array{minTemperature: float, maxTemperature: float, rainChance: int, hours: int}|null}
     */
    private function weather(Forecast $forecast): array
    {
        $now = CarbonImmutable::now();

        return [
            'enabled' => $forecast->enabled(),
            'current' => $forecast->current()?->toArray(),
            'next' => $forecast->between($now, $now->addHours(3))?->toArray(),
        ];
    }
}
