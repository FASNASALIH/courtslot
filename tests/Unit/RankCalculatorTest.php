<?php

namespace Tests\Unit;

use App\Support\RankCalculator;
use PHPUnit\Framework\TestCase;

class RankCalculatorTest extends TestCase
{
    public function test_highest_count_gets_rank_one(): void
    {
        $ranks = RankCalculator::dense([1 => 3, 2 => 9, 3 => 6]);

        $this->assertSame([1 => 3, 2 => 1, 3 => 2], $ranks);
    }

    public function test_ties_share_a_rank_and_the_next_rank_is_not_skipped(): void
    {
        // dense rank: 10,10 -> 1,1 ; next distinct value gets 2 (competition rank would give 3)
        $ranks = RankCalculator::dense([1 => 10, 2 => 10, 3 => 7, 4 => 0]);

        $this->assertSame([1 => 1, 2 => 1, 3 => 2, 4 => 3], $ranks);
    }

    public function test_all_equal_counts_share_rank_one(): void
    {
        $this->assertSame([1 => 1, 2 => 1, 3 => 1], RankCalculator::dense([1 => 0, 2 => 0, 3 => 0]));
    }

    public function test_empty_input_gives_empty_result(): void
    {
        $this->assertSame([], RankCalculator::dense([]));
    }
}
