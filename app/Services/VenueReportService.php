<?php

declare(strict_types=1);

namespace App\Services;

use App\DataTransferObjects\VenueReportFilters;
use App\Models\Venue;
use App\Queries\VenueBookingCountQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * API 2: venue list with confirmed-booking counts, filters, sorting and pagination,
 * plus the top-N and bottom-N venues.
 *
 * "Highest/lowest" are computed over the SAME filtered set (not just the current page),
 * so they stay stable while the client pages through the list.
 */
final class VenueReportService
{
    /**
     * @return LengthAwarePaginator<int, Venue>
     */
    public function paginate(VenueReportFilters $filters): LengthAwarePaginator
    {
        $startedAt = microtime(true);

        $paginator = $this->applySort($this->filtered($filters), $filters)
            ->paginate($filters->perPage)
            ->withQueryString();

        // Observability hook: one structured log line per report call.
        Log::info('report.venues', [
            'filters' => [
                'month' => $filters->month,
                'year' => $filters->year,
                'venue_id' => $filters->venueId,
                'min_count' => $filters->minCount,
                'max_count' => $filters->maxCount,
            ],
            'total' => $paginator->total(),
            'duration_ms' => round((microtime(true) - $startedAt) * 1000, 2),
        ]);

        return $paginator;
    }

    /**
     * @return Collection<int, Venue>
     */
    public function highest(VenueReportFilters $filters): Collection
    {
        return $this->filtered($filters)
            ->orderByRaw(VenueBookingCountQuery::COUNT_EXPRESSION.' desc')
            ->orderBy('venues.name')
            ->limit($filters->topN)
            ->get();
    }

    /**
     * @return Collection<int, Venue>
     */
    public function lowest(VenueReportFilters $filters): Collection
    {
        return $this->filtered($filters)
            ->orderByRaw(VenueBookingCountQuery::COUNT_EXPRESSION.' asc')
            ->orderBy('venues.name')
            ->limit($filters->topN)
            ->get();
    }

    /**
     * @return Builder<Venue>
     */
    private function filtered(VenueReportFilters $filters): Builder
    {
        $range = $filters->dateRange();
        $countExpression = VenueBookingCountQuery::COUNT_EXPRESSION;

        return VenueBookingCountQuery::build($range[0] ?? null, $range[1] ?? null)
            ->when($filters->venueId !== null, fn (Builder $q) => $q->where('venues.id', $filters->venueId))
            // min/max are applied on the expression itself (an alias is not allowed in WHERE)
            ->when($filters->minCount !== null, fn (Builder $q) => $q->whereRaw("{$countExpression} >= ?", [$filters->minCount]))
            ->when($filters->maxCount !== null, fn (Builder $q) => $q->whereRaw("{$countExpression} <= ?", [$filters->maxCount]));
    }

    /**
     * @param  Builder<Venue>  $query
     * @return Builder<Venue>
     */
    private function applySort(Builder $query, VenueReportFilters $filters): Builder
    {
        // sortBy / sortDir are whitelisted by VenueReportRequest, but the direction is still
        // normalised here because it is concatenated into raw SQL.
        $direction = $filters->sortDir === 'asc' ? 'asc' : 'desc';

        return match ($filters->sortBy) {
            'name' => $query->orderBy('venues.name', $direction),
            'id' => $query->orderBy('venues.id', $direction),
            default => $query
                ->orderByRaw(VenueBookingCountQuery::COUNT_EXPRESSION.' '.$direction)
                ->orderBy('venues.name'),
        };
    }
}
