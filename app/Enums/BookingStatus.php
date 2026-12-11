<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle state of a booking. Only Confirmed bookings block a slot and
 * only Confirmed bookings are counted in the reports.
 */
enum BookingStatus: string
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
}
