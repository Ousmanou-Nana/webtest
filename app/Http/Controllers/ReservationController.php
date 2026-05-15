<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Resources\MaterialResource;
use App\Http\Resources\ReservationResource;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService  $reservationService,
        private readonly AvailabilityService $availabilityService,
    ) {}

    /**
     * POST /api/v1/reservations
     */
    public function store(StoreReservationRequest $request): JsonResponse
    {
        $user = $request->user();

        // 403 if user is blocked
        if ($user->isBlocked()) {
            return response()->json([
                'message' => 'Votre compte est bloqué. Vous ne pouvez pas soumettre de demande.',
            ], 403);
        }

        $reservation = $this->reservationService->submit($user, $request->validated());

        return response()->json([
            'message' => 'Demande de réservation soumise avec succès. Vous serez notifié(e) par email et SMS.',
            'data'    => new ReservationResource($reservation),
        ], 201);
    }

    /**
     * GET /api/v1/reservations/available?start=&end=
     */
    public function available(Request $request): JsonResponse
    {
        $request->validate([
            'start' => ['required', 'date', 'after_or_equal:today'],
            'end'   => ['required', 'date', 'after:start'],
        ]);

        $materials = $this->availabilityService->checkAvailability(
            $request->query('start'),
            $request->query('end'),
        );

        return response()->json([
            'data'  => MaterialResource::collection($materials),
            'meta'  => [
                'start_date' => $request->query('start'),
                'end_date'   => $request->query('end'),
                'count'      => $materials->count(),
            ],
        ]);
    }
}
