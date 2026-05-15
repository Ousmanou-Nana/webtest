<?php
// app/Providers/AppServiceProvider.php

namespace App\Providers;

use App\Events\ReservationRejected;
use App\Events\ReservationSubmitted;
use App\Events\ReservationValidated;
use App\Listeners\SendAdminNotification;
use App\Listeners\SendReservationRejectedNotification;
use App\Listeners\SendReservationSubmittedNotification;
use App\Listeners\SendReservationValidatedNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {

        Event::listen(ReservationSubmitted::class, SendReservationSubmittedNotification::class);


        Event::listen(ReservationSubmitted::class, SendAdminNotification::class);

        
        Event::listen(ReservationValidated::class, SendReservationValidatedNotification::class);
        Event::listen(ReservationRejected::class,  SendReservationRejectedNotification::class);
    }
}
