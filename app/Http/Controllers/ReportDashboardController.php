<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DataTransferObjects\VenueReportFilters;
use App\Enums\BookingStatus;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingListService;
use App\Services\VenuePerformanceService;
use App\Services\VenueReportService;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Bonus: server-rendered dashboard at /reports.
 * Try /reports?month=12&year=2026&venue_id=1&status=confirmed
 *
 * The report numbers come from the same services as APIs 2 and 3 (no duplicated logic).
 * The booking list comes from BookingListService. The "reserve a slot" form on the page
 * calls the real API 1 (POST /api/bookings) with fetch().
 */
class ReportDashboardController extends Controller
{
    public function __invoke(
        Request $request,
        VenueReportService $reports,
        VenuePerformanceService $performance,
        BookingListService $bookingList,
    ): View {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'bookings_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $now = Carbon::now();
        $month = (int) ($validated['month'] ?? $now->month);
        $year = (int) ($validated['year'] ?? $now->year);
        $venueId = isset($validated['venue_id']) ? (int) $validated['venue_id'] : null;
        $status = isset($validated['status']) ? BookingStatus::from($validated['status']) : null;

        [$from, $to] = DateRange::forMonth($year, $month);

        $reportFilters = new VenueReportFilters(month: $month, year: $year, perPage: 50, topN: 3);
        $ranking = $performance->ranked($year, $month);

        return view('reports.dashboard', [
            // period + filters
            'month' => $month,
            'year' => $year,
            'periodLabel' => Carbon::create($year, $month, 1)->format('F Y'),
            'venueId' => $venueId,
            'status' => $status?->value,

            // report data (same services as the APIs)
            'venues' => $reports->paginate($reportFilters),
            'highest' => $reports->highest($reportFilters),
            'lowest' => $reports->lowest($reportFilters),
            'ranking' => $ranking,
            'categoryCounts' => $ranking->countBy(fn ($row) => $row->category->value),

            // bookings
            'totals' => $bookingList->totals($from, $to, $venueId),
            'bookings' => $bookingList->paginate($from, $to, $venueId, $status),

            // data for the filter bar 
            'venueOptions' => Venue::query()->orderBy('name')->get(['id', 'name']),
            'minDate' => Carbon::today()->toDateString(),
            'maxDate' => Carbon::today()->addDays(30)->toDateString(),
        ]);
    }
}