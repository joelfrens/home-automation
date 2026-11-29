<?php

namespace Joelfrens\HomeAutomation\Reminders\Weather;

use Carbon\CarbonInterface;
use Joelfrens\HomeAutomation\Reminders\Contracts\Weather;

/** Used when the host app provides no weather: always "unknown". */
final class NullWeather implements Weather
{
    public function outlook(CarbonInterface $from, CarbonInterface $to): ?WeatherOutlook
    {
        return null;
    }
}
