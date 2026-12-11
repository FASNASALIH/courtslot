<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use App\Enums\VenueCategory;

/**
 * One line of the monthly performance ranking (API 3 output).
 */
final readonly class VenuePerformanceRow
{
    public function __construct(
        public int $venueId,
        public string $venueName,
        public int $bookingCount,
        public VenueCategory $category,
        public int $rank,
    ) {}
}
