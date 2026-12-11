<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Ranking strategy for API 3: DENSE RANK.
 *
 * Highest count gets rank 1. Equal counts share a rank, and the next
 * distinct count gets the NEXT integer (no gaps).
 *
 *   counts 10, 10, 7, 0  ->  ranks 1, 1, 2, 3        (dense)
 *   same counts          ->  ranks 1, 1, 3, 4        (competition / "1224" ranking)
 *
 * Kept as a pure class (no database) so it is trivial to unit test.
 */
final class RankCalculator
{
    /**
     * @param  array<int|string, int>  $countsByKey  e.g. [venueId => bookingCount]
     * @return array<int|string, int>                same keys, value = dense rank
     */
    public static function dense(array $countsByKey): array
    {
        $distinct = array_values(array_unique(array_values($countsByKey)));
        rsort($distinct); // highest first

        $rankByCount = [];
        foreach ($distinct as $position => $count) {
            $rankByCount[$count] = $position + 1;
        }

        $ranks = [];
        foreach ($countsByKey as $key => $count) {
            $ranks[$key] = $rankByCount[$count];
        }

        return $ranks;
    }
}
