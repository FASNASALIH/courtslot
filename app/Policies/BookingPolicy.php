<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization rules for bookings. Laravel auto-discovers this class because it is
 * named {Model}Policy and lives in App\Policies.
 *
 * The "user" is the authenticated Sanctum user (taken from the bearer token, never
 * from the request body). View/cancel rules (own bookings only) belong in this class too.
 */
final class BookingPolicy
{
    /**
     * May this user book this court? Only venues that are active accept bookings.
     * Called as: Gate::forUser($user)->authorize('create', [Booking::class, $court]);
     */
    public function create(User $user, Court $court): Response
    {
        return $court->venue->is_active
            ? Response::allow()
            : Response::deny('This venue is not accepting bookings.');
    }
}