<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Read-only listing of bookings for the dashboard (the bonus UI).
 * Not one of the three required APIs; it exists so the page can show the bookings
 * behind the report numbers.
 */
final class BookingListService
{
    /**
     * @param  string  $from  inclusive Y-m-d
     * @param  string  $to    inclusive Y-m-d
     * @return LengthAwarePaginator<int, Booking>
     */
    public function paginate(
        string $from,
        string $to,
        ?int $venueId = null,
        ?BookingStatus $status = null,
        int $perPage = 10,
    ): LengthAwarePaginator {
        return $this->base($from, $to, $venueId)
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status->value))
            // load only what the table shows: no N+1 queries
            ->with(['user:id,name', 'court.venue:id,name'])
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            // own page name so it never clashes with the "page" parameter of the venue report
            ->paginate($perPage, ['*'], 'bookings_page')
            ->withQueryString();
    }

    /**
     * Number of confirmed and cancelled bookings in the period (for the summary cards).
     *
     * @return array{confirmed: int, cancelled: int}
     */
    public function totals(string $from, string $to, ?int $venueId = null): array
    {
        $rows = $this->base($from, $to, $venueId)
            ->toBase() // plain query builder: keeps the status values as raw strings
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'confirmed' => (int) ($rows[BookingStatus::Confirmed->value] ?? 0),
            'cancelled' => (int) ($rows[BookingStatus::Cancelled->value] ?? 0),
        ];
    }

    /**
     * @return Builder<Booking>
     */
    private function base(string $from, string $to, ?int $venueId): Builder
    {
        return Booking::query()
            ->whereBetween('booking_date', [$from, $to])
            ->when(
                $venueId !== null,
                fn (Builder $query) => $query->whereHas('court', fn (Builder $court) => $court->where('venue_id', $venueId))
            );
    }
}