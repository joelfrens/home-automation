<?php

namespace Joelfrens\HomeAutomation\Reminders;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Joelfrens\HomeAutomation\Reminders\Console\SendDueReminders;
use Joelfrens\HomeAutomation\Reminders\Contracts\Weather;
use Joelfrens\HomeAutomation\Reminders\Weather\NullWeather;

/**
 * Plugs the reminders package into the Laravel app (auto-discovered via composer.json).
 */
class RemindersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/reminders.php', 'reminders');

        $this->app->singleton(EventPlanner::class, fn ($app) => new EventPlanner($app['config']->get('reminders.timezone')));
        $this->app->singleton(EventExtractor::class, fn ($app) => new EventExtractor($app['config']->get('reminders.timezone')));

        // Weather for routines ("gloves below 5 °C"). The host app may bind a real one;
        // bindIf keeps that binding, otherwise the weather is simply "unknown".
        $this->app->bindIf(Weather::class, NullWeather::class);
        $this->app->bind(RoutineBoard::class, fn ($app) => new RoutineBoard($app['config']->get('reminders.timezone'), $app->make(Weather::class)));
        $this->app->singleton(RoutineChecks::class);
        $this->app->singleton(RoutinePlanner::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([SendDueReminders::class]);

            $this->publishes([
                __DIR__.'/../config/reminders.php' => config_path('reminders.php'),
            ], 'reminders-config');
        }

        // Check for due reminders every minute (needs `php artisan schedule:work` running).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('reminders:send')->everyMinute()->withoutOverlapping();
        });
    }
}
