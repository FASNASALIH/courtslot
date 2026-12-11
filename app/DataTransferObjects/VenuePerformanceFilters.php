<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use App\Enums\VenueCategory;

/**
 * Filters, sorting and paging options for API 3 (Venue Performance & Ranking).
 * Month and year are always concrete: the controller defaults them to "now".
 */
final readonly class VenuePerformanceFilters
{
    public function __construct(
        public int $month,
        public int $year,
        public ?VenueCategory $category = null,
        public ?int $venueId = null,
        public int $perPage = 20,
        public string $sortBy = 'rank',   // rank | booking_count | venue_name
        public string $sortDir = 'asc',   // asc | desc
    ) {}
}
