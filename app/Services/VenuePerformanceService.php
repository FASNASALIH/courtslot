<?php

declare(strict_types=1);

namespace App\Services;

use App\DataTransferObjects\VenuePerformanceFilters;
use App\DataTransferObjects\VenuePerformanceRow;
use App\Enums\VenueCategory;
use App\Models\Venue;
use App\Queries\VenueBookingCountQuery;
use App\Support\DateRange;
use App\Support\RankCalculator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * API 3: monthly venue performance.
 *
 *  1. count confirmed bookings per venue for the month (every venue, zero included)
 *  2. rank over ALL venues with dense ranking
 *  3. only then apply category/venue filters, sorting and pagination
 *
 * Ranking happens BEFORE filtering on purpose: a venue's rank must not change just
 * because the client filtered the list down to category "B".
 */
final class VenuePerformanceService
{
    /**
     * Full ranking for one month, ordered by rank then venue name.
     *
     * @return Collection<int, VenuePerformanceRow>
     */
    public function ranked(int $year, int $month): Collection
    {
        [$from, $to] = DateRange::forMonth($year, $month);

        $venues = VenueBookingCountQuery::build($from, $to)->get();

        $counts = $venues
            ->mapWithKeys(fn (Venue $venue) => [(int) $venue->id => (int) $venue->booking_count])
            ->all();

        $ranks = RankCalculator::dense($counts);

        return $venues
            ->map(fn (Venue $venue) => new VenuePerformanceRow(
                venueId: (int) $venue->id,
                venueName: $venue->name,
                bookingCount: (int) $venue->booking_count,
                category: VenueCategory::fromCount((int) $venue->booking_count),
                rank: $ranks[(int) $venue->id],
            ))
            ->sortBy([['rank', 'asc'], ['venueName', 'asc']])
            ->values();
    }

    /**
     * @return LengthAwarePaginator<int, VenuePerformanceRow>
     */
    public function paginate(VenuePerformanceFilters $filters): LengthAwarePaginator
    {
        $startedAt = microtime(true);

        $rows = $this->ranked($filters->year, $filters->month);

        if ($filters->category !== null) {
            $rows = $rows->filter(fn (VenuePerformanceRow $row) => $row->category === $filters->category);
        }

        if ($filters->venueId !== null) {
            $rows = $rows->filter(fn (VenuePerformanceRow $row) => $row->venueId === $filters->venueId);
        }

        $rows = $this->sorted($rows, $filters)->values();

        $page = Paginator::resolveCurrentPage();

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $filters->perPage)->values(),
            $rows->count(),
            $filters->perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'query' => request()->query()],
        );

        Log::info('report.venue_performance', [
            'month' => $filters->month,
            'year' => $filters->year,
            'total' => $paginator->total(),
            'duration_ms' => round((microtime(true) - $startedAt) * 1000, 2),
        ]);

        return $paginator;
    }

    /**
     * @param  Collection<int, VenuePerformanceRow>  $rows
     * @return Collection<int, VenuePerformanceRow>
     */
    private function sorted(Collection $rows, VenuePerformanceFilters $filters): Collection
    {
        $direction = $filters->sortDir === 'desc' ? 'desc' : 'asc';

        return match ($filters->sortBy) {
            'booking_count' => $rows->sortBy([['bookingCount', $direction], ['venueName', 'asc']]),
            'venue_name' => $rows->sortBy([['venueName', $direction]]),
            default => $rows->sortBy([['rank', $direction], ['venueName', 'asc']]),
        };
    }
}
