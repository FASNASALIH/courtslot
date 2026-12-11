<?php

namespace Tests\Unit;

use App\Enums\VenueCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VenueCategoryTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: VenueCategory}>
     */
    public static function boundaries(): array
    {
        return [
            'zero' => [0, VenueCategory::D],
            'just below C' => [4, VenueCategory::D],
            'lower edge of C' => [5, VenueCategory::C],
            'upper edge of C' => [9, VenueCategory::C],
            'lower edge of B' => [10, VenueCategory::B],
            'upper edge of B' => [15, VenueCategory::B],
            'just above B' => [16, VenueCategory::A],
            'far above' => [100, VenueCategory::A],
        ];
    }

    #[DataProvider('boundaries')]
    public function test_it_maps_booking_counts_to_categories(int $count, VenueCategory $expected): void
    {
        $this->assertSame($expected, VenueCategory::fromCount($count));
    }
}
