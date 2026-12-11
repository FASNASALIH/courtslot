<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Bookings\ReserveSlotAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Thin controller: validate (FormRequest) -> run the use case (Action) -> shape the output (Resource).
 * No business logic lives here.
 */
class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, ReserveSlotAction $reserveSlot): JsonResponse
    {
        $booking = $reserveSlot->execute($request->toData((int) $request->user()->getAuthIdentifier()));

        return BookingResource::make($booking->load('court.venue'))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
