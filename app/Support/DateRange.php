<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Turns "month/year" filters into an inclusive [from, to] pair of Y-m-d strings.
 * A BETWEEN on booking_date can use the (booking_date) index, unlike YEAR(col)/MONTH(col).
 */
final class DateRange
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function forMonth(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function forYear(int $year): array
    {
        return [sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)];
    }

    /**
     * @return array{0: string, 1: string}|null  null means "no date restriction"
     */
    public static function from(?int $year, ?int $month): ?array
    {
        if ($year === null) {
            return null; // the request validation guarantees a month never arrives without a year
        }

        return $month === null ? self::forYear($year) : self::forMonth($year, $month);
    }
}
