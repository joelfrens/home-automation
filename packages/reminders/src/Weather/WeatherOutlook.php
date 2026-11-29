<?php

namespace Joelfrens\HomeAutomation\Reminders\Weather;

final readonly class WeatherOutlook
{
    public function __construct(
        public float $minTemperature,
        public float $maxTemperature,
        public int $rainChance, // percent
    ) {}
}
