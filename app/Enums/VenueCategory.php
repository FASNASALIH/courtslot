<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Monthly performance category of a venue (API 3).
 *
 *  A : more than 15 bookings
 *  B : 10 - 15 bookings
 *  C : 5 - 9 bookings
 *  D : fewer than 5 bookings
 */
enum VenueCategory: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    public static function fromCount(int $bookingCount): self
    {
        return match (true) {
            $bookingCount > 15 => self::A,
            $bookingCount >= 10 => self::B,
            $bookingCount >= 5 => self::C,
            default => self::D,
        };
    }
}
