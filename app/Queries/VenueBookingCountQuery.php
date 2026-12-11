<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Builder;

/**
 * The single source of truth for "how many CONFIRMED bookings does each venue have?".
 * Used by API 2 (reports), API 3 (performance) and the dashboard, so the counting rule
 * ("confirmed only") lives in exactly one place.
 *
 * Shape of the SQL:
 *
 *   SELECT venues.*, COALESCE(vc.booking_count, 0) AS booking_count
 *   FROM venues
 *   LEFT JOIN (
 *       SELECT courts.venue_id, COUNT(bookings.id) AS booking_count
 *       FROM bookings JOIN courts ON courts.id = bookings.court_id
 *       WHERE bookings.status = 'confirmed' [AND bookings.booking_date BETWEEN ? AND ?]
 *       GROUP BY courts.venue_id
 *   ) vc ON vc.venue_id = venues.id
 *
 * LEFT JOIN + COALESCE means venues with zero bookings still appear (with 0).
 * The outer query has no GROUP BY, so pagination and filtering stay simple and portable
 * across MySQL / PostgreSQL / SQLite.
 */
final class VenueBookingCountQuery
{
    /** Use this expression in WHERE / ORDER BY; an alias cannot be used in WHERE. */
    public const COUNT_EXPRESSION = 'COALESCE(vc.booking_count, 0)';

    /**
     * @param  string|null  $from  inclusive Y-m-d lower bound on booking_date
     * @param  string|null  $to    inclusive Y-m-d upper bound on booking_date
     * @return Builder<Venue>
     */
    public static function build(?string $from = null, ?string $to = null): Builder
    {
        $counts = Booking::query()
            ->join('courts', 'courts.id', '=', 'bookings.court_id')
            ->where('bookings.status', BookingStatus::Confirmed->value)
            ->when(
                $from !== null && $to !== null,
                fn ($query) => $query->whereBetween('bookings.booking_date', [$from, $to])
            )
            ->groupBy('courts.venue_id')
            ->selectRaw('courts.venue_id as venue_id, COUNT(bookings.id) as booking_count');

        return Venue::query()
            ->leftJoinSub($counts, 'vc', 'vc.venue_id', '=', 'venues.id')
            ->select('venues.*')
            ->selectRaw(self::COUNT_EXPRESSION.' as booking_count');
    }
}
