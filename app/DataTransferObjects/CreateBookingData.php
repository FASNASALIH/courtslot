<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

/**
 * Immutable, validated input for the "reserve slot" use case.
 * The action never touches the HTTP request; it only receives this object.
 */
final readonly class CreateBookingData
{
    public function __construct(
        public int $userId,
        public int $courtId,
        public string $bookingDate, // Y-m-d
        public string $startTime,   // H:i:s
        public string $endTime,     // H:i:s
    ) {}
}
