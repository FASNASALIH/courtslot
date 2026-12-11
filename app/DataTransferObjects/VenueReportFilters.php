<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use App\Support\DateRange;

/**
 * Filters, sorting and paging options for API 2 (Venue Reports).
 */
final readonly class VenueReportFilters
{
    public function __construct(
        public ?int $month = null,
        public ?int $year = null,
        public ?int $venueId = null,
        public ?int $minCount = null,
        public ?int $maxCount = null,
        public int $perPage = 20,
        public string $sortBy = 'booking_count', // booking_count | name | id
        public string $sortDir = 'desc',         // asc | desc
        public int $topN = 3,                    // size of highest/lowest lists
    ) {}

    /**
     * @return array{0: string, 1: string}|null  [from, to] as Y-m-d, or null for "all time"
     */
    public function dateRange(): ?array
    {
        return DateRange::from($this->year, $this->month);
    }
}
