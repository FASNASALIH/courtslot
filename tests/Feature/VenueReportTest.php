<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API 2 - GET /api/reports/venues
 */
class VenueReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * Creates a venue with one court and the requested number of bookings on $date.
     */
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
     * @return array<string, int>  venue name => booking_count from the "data" list
     */
    private function countsByName(\Illuminate\Testing\TestResponse $response): array
    {
        return collect($response->json('data'))->pluck('booking_count', 'name')->all();
    }

    public function test_it_counts_only_confirmed_bookings_and_lists_venues_without_bookings(): void
    {
        $this->venue('Alpha', confirmed: 3, cancelled: 2);
        $this->venue('Bravo', confirmed: 0);

        $response = $this->getJson('/api/reports/venues')->assertOk();

        $this->assertSame(['Alpha' => 3, 'Bravo' => 0], $this->countsByName($response));
    }

    public function test_response_contains_venue_details(): void
    {
        $venue = $this->venue('Alpha', confirmed: 1);

        $this->getJson('/api/reports/venues')
            ->assertOk()
            ->assertJsonPath('data.0.id', $venue->id)
            ->assertJsonPath('data.0.open_time', '06:00')
            ->assertJsonPath('data.0.close_time', '22:00')
            ->assertJsonPath('data.0.timezone', 'Asia/Kolkata')
            ->assertJsonPath('data.0.is_active', true)
            ->assertJsonPath('data.0.booking_count', 1);
    }

    public function test_month_and_year_filters_restrict_the_counted_bookings(): void
    {
        $venue = $this->venue('Alpha', confirmed: 2, date: '2026-12-05');
        Booking::factory()->count(4)->for($venue->courts()->first())
            ->create(['user_id' => $this->user->id, 'booking_date' => '2026-11-20']);

        $december = $this->getJson('/api/reports/venues?month=12&year=2026')->assertOk();
        $november = $this->getJson('/api/reports/venues?month=11&year=2026')->assertOk();
        $wholeYear = $this->getJson('/api/reports/venues?year=2026')->assertOk();
        $otherYear = $this->getJson('/api/reports/venues?year=2025')->assertOk();

        $this->assertSame(['Alpha' => 2], $this->countsByName($december));
        $this->assertSame(['Alpha' => 4], $this->countsByName($november));
        $this->assertSame(['Alpha' => 6], $this->countsByName($wholeYear));
        $this->assertSame(['Alpha' => 0], $this->countsByName($otherYear));
    }

    public function test_month_requires_year(): void
    {
        $this->getJson('/api/reports/venues?month=12')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year']);
    }

    public function test_venue_id_filter(): void
    {
        $alpha = $this->venue('Alpha', confirmed: 2);
        $this->venue('Bravo', confirmed: 5);

        $response = $this->getJson('/api/reports/venues?venue_id='.$alpha->id)->assertOk();

        $this->assertSame(['Alpha' => 2], $this->countsByName($response));
    }

    public function test_min_and_max_count_filters(): void
    {
        $this->venue('Alpha', confirmed: 1);
        $this->venue('Bravo', confirmed: 4);
        $this->venue('Charlie', confirmed: 8);

        $min = $this->getJson('/api/reports/venues?min_count=4')->assertOk();
        $max = $this->getJson('/api/reports/venues?max_count=4')->assertOk();
        $range = $this->getJson('/api/reports/venues?min_count=2&max_count=5')->assertOk();

        $this->assertEqualsCanonicalizing(['Bravo', 'Charlie'], array_keys($this->countsByName($min)));
        $this->assertEqualsCanonicalizing(['Alpha', 'Bravo'], array_keys($this->countsByName($max)));
        $this->assertSame(['Bravo' => 4], $this->countsByName($range));
    }

    public function test_max_count_cannot_be_lower_than_min_count(): void
    {
        $this->getJson('/api/reports/venues?min_count=10&max_count=2')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_count']);
    }

    public function test_pagination(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E'] as $i => $name) {
            $this->venue("Venue {$name}", confirmed: $i + 1);
        }

        $first = $this->getJson('/api/reports/venues?page=1&per_page=2')->assertOk();
        $last = $this->getJson('/api/reports/venues?page=3&per_page=2')->assertOk();

        $first->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 3);

        $last->assertJsonCount(1, 'data')->assertJsonPath('meta.current_page', 3);
    }

    public function test_per_page_is_capped(): void
    {
        $this->getJson('/api/reports/venues?per_page=1000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_sorting(): void
    {
        $this->venue('Charlie', confirmed: 1);
        $this->venue('Alpha', confirmed: 3);
        $this->venue('Bravo', confirmed: 2);

        $defaultSort = $this->getJson('/api/reports/venues')->assertOk();
        $byNameAsc = $this->getJson('/api/reports/venues?sort_by=name&sort_dir=asc')->assertOk();
        $byCountAsc = $this->getJson('/api/reports/venues?sort_by=booking_count&sort_dir=asc')->assertOk();

        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $defaultSort->json('data.*.name'));   // count desc
        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $byNameAsc->json('data.*.name'));
        $this->assertSame(['Charlie', 'Bravo', 'Alpha'], $byCountAsc->json('data.*.name'));
    }

    public function test_invalid_sort_field_is_rejected(): void
    {
        $this->getJson('/api/reports/venues?sort_by=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_highest_and_lowest_count_venues(): void
    {
        $this->venue('V5', confirmed: 5);
        $this->venue('V4', confirmed: 4);
        $this->venue('V3', confirmed: 3);
        $this->venue('V2', confirmed: 2);
        $this->venue('V1', confirmed: 1);

        $response = $this->getJson('/api/reports/venues?top_n=2&per_page=2&page=2')->assertOk();

        // top/bottom lists cover the whole filtered set, not just the requested page
        $this->assertSame(['V5', 'V4'], $response->json('highest_count_venues.*.name'));
        $this->assertSame(['V1', 'V2'], $response->json('lowest_count_venues.*.name'));
        $this->assertSame(5, $response->json('highest_count_venues.0.booking_count'));
    }

    public function test_highest_and_lowest_default_to_three_entries(): void
    {
        foreach (range(1, 5) as $n) {
            $this->venue("V{$n}", confirmed: $n);
        }

        $this->getJson('/api/reports/venues')
            ->assertOk()
            ->assertJsonCount(3, 'highest_count_venues')
            ->assertJsonCount(3, 'lowest_count_venues');
    }
}
