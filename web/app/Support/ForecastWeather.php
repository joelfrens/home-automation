<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Joelfrens\HomeAutomation\Reminders\Contracts\Weather;
use Joelfrens\HomeAutomation\Reminders\Weather\WeatherOutlook;
use Joelfrens\HomeAutomation\Weather\Forecast;

/**
 * Connects the two packages: routines (packages/reminders) ask "what's the weather between
 * 07:45 and 08:45?", and the forecast (packages/weather) answers. Neither package knows the
 * other; this small adapter in the app plugs one into the other (bound in AppServiceProvider).
 */
class ForecastWeather implements Weather
{
    public function __construct(private readonly Forecast $forecast) {}

    public function outlook(CarbonInterface $from, CarbonInterface $to): ?WeatherOutlook
    {
        $outlook = $this->forecast->between($from, $to);

        return $outlook === null ? null : new WeatherOutlook(
            minTemperature: $outlook->minTemperature,
            maxTemperature: $outlook->maxTemperature,
            rainChance: $outlook->rainChance,
        );
    }
}
