<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API 3 - GET /api/reports/venues/performance
 */
class VenuePerformanceTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/reports/venues/performance?month=12&year=2026';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function venue(string $name, int $confirmed, int $cancelled = 0, string $date = '2026-12-05'): Venue
    {
        $venue = Venue::factory()->create(['name' => $name]);
        $court = Court::factory()->for($venue)->create();

        if ($confirmed > 0) {
            Booking::factory()->count($confirmed)->for($court)
                ->create(['user_id' => $this->user->id, 'booking_date' => $date]);
        }

        if ($cancelled > 0) {
            Booking::factory()->count($cancelled)->cancelled()->for($court)
                ->create(['user_id' => $this->user->id, 'booking_date' => $date]);
        }

        return $venue;
    }

    /**
     * @return array<string, array<string, mixed>>  venue_name => row
     */
    private function rowsByName(\Illuminate\Testing\TestResponse $response): array
    {
        return collect($response->json('data'))->keyBy('venue_name')->all();
    }

    public function test_output_has_the_required_fields(): void
    {
        $venue = $this->venue('Alpha', confirmed: 3);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonStructure(['data' => [['venue_id', 'venue_name', 'booking_count', 'category', 'rank']]])
            ->assertJsonPath('data.0.venue_id', $venue->id)
            ->assertJsonPath('data.0.venue_name', 'Alpha')
            ->assertJsonPath('data.0.booking_count', 3)
            ->assertJsonPath('data.0.category', 'D')
            ->assertJsonPath('data.0.rank', 1)
            ->assertJsonPath('ranking_method', 'dense');
    }

    public function test_category_boundaries(): void
    {
        // counts chosen on both sides of every boundary: 4|5, 9|10, 15|16
        $this->venue('Count 4', confirmed: 4);
        $this->venue('Count 5', confirmed: 5);
        $this->venue('Count 9', confirmed: 9);
        $this->venue('Count 10', confirmed: 10);
        $this->venue('Count 15', confirmed: 15);
        $this->venue('Count 16', confirmed: 16);
        $this->venue('Count 0', confirmed: 0);

        $rows = $this->rowsByName($this->getJson(self::URL)->assertOk());

        $this->assertSame('D', $rows['Count 0']['category']);
        $this->assertSame('D', $rows['Count 4']['category']);
        $this->assertSame('C', $rows['Count 5']['category']);
        $this->assertSame('C', $rows['Count 9']['category']);
        $this->assertSame('B', $rows['Count 10']['category']);
        $this->assertSame('B', $rows['Count 15']['category']);
        $this->assertSame('A', $rows['Count 16']['category']);
    }

    public function test_ranks_are_ordered_by_booking_count(): void
    {
        $this->venue('Low', confirmed: 1);
        $this->venue('High', confirmed: 6);
        $this->venue('Mid', confirmed: 3);

        $response = $this->getJson(self::URL)->assertOk();

        $this->assertSame(['High', 'Mid', 'Low'], $response->json('data.*.venue_name'));
        $this->assertSame([1, 2, 3], $response->json('data.*.rank'));
    }

    public function test_ties_use_dense_ranking(): void
    {
        $this->venue('Beta', confirmed: 5);
        $this->venue('Alpha', confirmed: 5);
        $this->venue('Gamma', confirmed: 3);

        $rows = $this->rowsByName($this->getJson(self::URL)->assertOk());

        $this->assertSame(1, $rows['Alpha']['rank']);
        $this->assertSame(1, $rows['Beta']['rank']);
        $this->assertSame(2, $rows['Gamma']['rank']); // competition ranking would give 3
    }

    public function test_tied_venues_are_listed_alphabetically(): void
    {
        $this->venue('Beta', confirmed: 5);
        $this->venue('Alpha', confirmed: 5);

        $this->assertSame(
            ['Alpha', 'Beta'],
            $this->getJson(self::URL)->assertOk()->json('data.*.venue_name')
        );
    }

    public function test_only_confirmed_bookings_in_the_requested_month_are_counted(): void
    {
        $venue = $this->venue('Alpha', confirmed: 2, cancelled: 3, date: '2026-12-05');
        Booking::factory()->count(7)->for($venue->courts()->first())
            ->create(['user_id' => $this->user->id, 'booking_date' => '2026-11-30']);
        Booking::factory()->count(7)->for($venue->courts()->first())
            ->create(['user_id' => $this->user->id, 'booking_date' => '2027-01-01']);

        $rows = $this->rowsByName($this->getJson(self::URL)->assertOk());

        $this->assertSame(2, $rows['Alpha']['booking_count']);
    }

    public function test_venues_without_bookings_are_included_with_the_lowest_rank(): void
    {
        $this->venue('Busy', confirmed: 5);
        $this->venue('Empty', confirmed: 0);

        $rows = $this->rowsByName($this->getJson(self::URL)->assertOk());

        $this->assertSame(0, $rows['Empty']['booking_count']);
        $this->assertSame('D', $rows['Empty']['category']);
        $this->assertSame(2, $rows['Empty']['rank']);
    }

    public function test_category_filter_does_not_change_ranks(): void
    {
        $this->venue('Top', confirmed: 16);   // A, rank 1
        $this->venue('Middle', confirmed: 12); // B, rank 2
        $this->venue('Small', confirmed: 6);  // C, rank 3

        $rows = $this->rowsByName($this->getJson(self::URL.'&category=C')->assertOk());

        $this->assertSame(['Small'], array_keys($rows));
        $this->assertSame(3, $rows['Small']['rank']);
    }

    public function test_invalid_category_is_rejected(): void
    {
        $this->getJson(self::URL.'&category=Z')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category']);
    }

    public function test_pagination_and_sorting(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E'] as $i => $name) {
            $this->venue("Venue {$name}", confirmed: $i + 1);
        }

        $page = $this->getJson(self::URL.'&per_page=2&page=2&sort_by=venue_name&sort_dir=asc')->assertOk();

        $page->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.current_page', 2);
        $this->assertSame(['Venue C', 'Venue D'], $page->json('data.*.venue_name'));
    }

    public function test_month_and_year_default_to_the_current_month(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 10:00:00'));
        $this->venue('Alpha', confirmed: 2, date: '2026-12-05');

        $this->getJson('/api/reports/venues/performance')
            ->assertOk()
            ->assertJsonPath('period.month', 12)
            ->assertJsonPath('period.year', 2026)
            ->assertJsonPath('data.0.booking_count', 2);
    }
}
