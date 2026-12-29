<?php

namespace App\Providers;

use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \App\Models\Booking\Booking::observe(\App\Observers\BookingLoyaltyObserver::class);

        // تشغيل المهام المجدولة مع زيارات الموقع (حل مؤقت لين يتفعل cron)
        if (! $this->app->runningInConsole()) {
            $this->app->terminating(fn () => $this->runDueTasks());
        }
    }

    private function runDueTasks(): void
    {
        $run = function (string $key, int $minutes, Closure $job) {
            if (Cache::add("job:$key", true, now()->addMinutes($minutes))) {
                try {
                    $job();
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        };

        $run('subs', 60, fn () => Artisan::call('subscriptions:expire'));
        $run('bookings', 5, fn () => Artisan::call('bookings:cancel-expired'));
        $run('modifications', 60, fn () => app(\App\Services\BookingModificationService::class)->expireStale());
        $run('recurring', 1440, fn () => Artisan::call('trips:generate-recurring'));
        // $run('funds', 1440, fn () => Artisan::call('financial:release-funds'));
    }
}