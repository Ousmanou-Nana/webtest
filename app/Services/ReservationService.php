<?php


namespace App\Services;

use App\Enums\ReservationStatus;
use App\Events\ReservationSubmitted;
use App\Models\Reservation;
use App\Models\User;

class ReservationService
{
    public function __construct(
        private readonly AvailabilityService $availabilityService
    ) {}

    public function submit(User $user, array $data): Reservation
    {
        $reservation = Reservation::create([
            'user_id'     => $user->id,
            'material_id' => null, // assigned at validation
            'start_date'  => $data['start_date'],
            'end_date'    => $data['end_date'],
            'status'      => ReservationStatus::Pending,
        ]);

        $reservation->load(['user', 'material']);

        // Fire event → sends email + SMS
        event(new ReservationSubmitted($reservation));

        return $reservation;
    }
}
