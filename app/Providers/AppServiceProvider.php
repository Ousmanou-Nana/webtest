<?php

namespace App\Providers;

use App\Events\ReservationSubmitted;
use App\Listeners\SendReservationSubmittedNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Event::listen(
            ReservationSubmitted::class,
            SendReservationSubmittedNotification::class,
        );
    }
}
