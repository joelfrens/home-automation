<?php

namespace Joelfrens\HomeAutomation\Reminders\Contracts;

use Carbon\CarbonInterface;
use Joelfrens\HomeAutomation\Reminders\Weather\WeatherOutlook;

/**
 * What the routines need to know about the weather ("gloves below 5 °C").
 *
 * This package doesn't fetch weather itself and doesn't depend on any weather package:
 * the host app binds an implementation (web/ uses packages/weather). Without one,
 * NullWeather says "unknown" and weather-dependent items show "check the weather".
 */
interface Weather
{
    /** The weather between two moments, or null when unknown. */
    public function outlook(CarbonInterface $from, CarbonInterface $to): ?WeatherOutlook;
}
