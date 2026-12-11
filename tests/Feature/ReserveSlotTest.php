<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * API 1 - POST /api/bookings
 *
 * The clock is frozen at Thu 10 Dec 2026, 10:00 (Asia/Kolkata) so every date rule is deterministic.
 * Venue hours: 06:00 - 22:00.  "Tomorrow" = 2026-12-11.  "Today + 30 days" = 2027-01-09.
 */
class ReserveSlotTest extends TestCase
{
    use RefreshDatabase;

    private const TOMORROW = '2026-12-11';

    private Venue $venue;
    private Court $court;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'Asia/Kolkata'));

        $this->venue = Venue::factory()->create([
            'open_time' => '06:00:00',
            'close_time' => '22:00:00',
            'timezone' => 'Asia/Kolkata',
            'is_active' => true,
        ]);
        $this->court = Court::factory()->for($this->venue)->create(['name' => 'Court 1']);
        $this->user = User::factory()->create();
        $this->actingAs($this->user, 'sanctum');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'court_id' => $this->court->id,
            'booking_date' => self::TOMORROW,
            'start_time' => '10:00',
            'end_time' => '11:00',
        ], $overrides);
    }

    private function existingBooking(string $start = '10:00:00', string $end = '11:00:00', ?BookingStatus $status = null): Booking
    {
        return Booking::factory()->for($this->court)->create([
            'user_id' => $this->user->id,
            'booking_date' => self::TOMORROW,
            'start_time' => $start,
            'end_time' => $end,
            'status' => $status ?? BookingStatus::Confirmed,
        ]);
    }

    // ---------------------------------------------------------------- happy path

    public function test_it_reserves_a_free_slot(): void
    {
        $response = $this->postJson('/api/bookings', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.court.id', $this->court->id)
            ->assertJsonPath('data.venue.id', $this->venue->id)
            ->assertJsonPath('data.booking_date', self::TOMORROW)
            ->assertJsonPath('data.start_time', '10:00')
            ->assertJsonPath('data.end_time', '11:00')
            ->assertJsonPath('data.duration_minutes', 60)
            ->assertJsonPath('data.status', 'confirmed');

        $reference = $response->json('data.booking_reference');
        $this->assertMatchesRegularExpression('/^BK-[0-9A-HJKMNP-TV-Z]{26}$/', $reference);
        $this->assertDatabaseHas('bookings', [
            'court_id' => $this->court->id,
            'user_id' => $this->user->id,
            'booking_reference' => $reference,
            'booking_date' => self::TOMORROW,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
        ]);
    }

    public function test_booking_references_are_unique(): void
    {
        $first = Booking::factory()->for($this->court)->create();
        $second = Booking::factory()->for($this->court)->create();

        $this->assertNotSame($first->booking_reference, $second->booking_reference);
    }

    public function test_same_slot_on_another_court_is_allowed(): void
    {
        $this->existingBooking();
        $otherCourt = Court::factory()->for($this->venue)->create(['name' => 'Court 2']);

        $this->postJson('/api/bookings', $this->payload(['court_id' => $otherCourt->id]))->assertCreated();
    }

    public function test_same_time_on_another_date_is_allowed(): void
    {
        $this->existingBooking();

        $this->postJson('/api/bookings', $this->payload(['booking_date' => '2026-12-12']))->assertCreated();
    }

    // ---------------------------------------------------------------- overlap / exclusivity

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function overlappingSlots(): array
    {
        // existing booking is 10:00 - 11:00
        return [
            'identical slot' => ['10:00', '11:00'],
            'starts inside existing' => ['10:30', '11:30'],
            'ends inside existing' => ['09:30', '10:30'],
            'fully inside existing' => ['10:15', '10:45'],
            'fully encloses existing' => ['09:30', '11:30'],
        ];
    }

    #[DataProvider('overlappingSlots')]
    public function test_overlapping_slot_is_rejected_with_409(string $start, string $end): void
    {
        $this->existingBooking('10:00:00', '11:00:00');

        $this->postJson('/api/bookings', $this->payload(['start_time' => $start, 'end_time' => $end]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'slot_unavailable');

        $this->assertDatabaseCount('bookings', 1);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function adjacentSlots(): array
    {
        return [
            'starts exactly when existing ends' => ['11:00', '12:00'],
            'ends exactly when existing starts' => ['09:00', '10:00'],
        ];
    }

    #[DataProvider('adjacentSlots')]
    public function test_back_to_back_slots_are_allowed(string $start, string $end): void
    {
        $this->existingBooking('10:00:00', '11:00:00');

        $this->postJson('/api/bookings', $this->payload(['start_time' => $start, 'end_time' => $end]))
            ->assertCreated();
    }

    public function test_cancelled_booking_does_not_block_the_slot(): void
    {
        $this->existingBooking('10:00:00', '11:00:00', BookingStatus::Cancelled);

        $this->postJson('/api/bookings', $this->payload())->assertCreated();
    }

    public function test_second_request_for_the_same_slot_loses(): void
    {
        // Sequential stand-in for a race: the second caller must get 409 and only one row may exist.
        // True parallelism is covered by scripts/concurrency-test.sh against a real MySQL server.
        $other = User::factory()->create();

        $this->postJson('/api/bookings', $this->payload())->assertCreated();
        $this->actingAs($other, 'sanctum')
            ->postJson('/api/bookings', $this->payload())
            ->assertStatus(409);

        $this->assertSame(1, Booking::query()->where('court_id', $this->court->id)->count());
    }

    // ---------------------------------------------------------------- working hours

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function outsideWorkingHours(): array
    {
        return [
            'starts before opening' => ['05:30', '06:30'],
            'ends after closing' => ['21:30', '22:30'],
            'entirely at night' => ['23:00', '23:30'],
        ];
    }

    #[DataProvider('outsideWorkingHours')]
    public function test_booking_outside_working_hours_is_rejected(string $start, string $end): void
    {
        $this->postJson('/api/bookings', $this->payload(['start_time' => $start, 'end_time' => $end]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time']);
    }

    public function test_booking_exactly_at_opening_and_closing_time_is_allowed(): void
    {
        $this->postJson('/api/bookings', $this->payload(['start_time' => '06:00', 'end_time' => '07:00']))->assertCreated();
        $this->postJson('/api/bookings', $this->payload(['start_time' => '21:00', 'end_time' => '22:00']))->assertCreated();
    }

    // ---------------------------------------------------------------- 30-day window

    public function test_booking_exactly_30_days_ahead_is_allowed(): void
    {
        $this->postJson('/api/bookings', $this->payload(['booking_date' => '2027-01-09']))->assertCreated();
    }

    public function test_booking_31_days_ahead_is_rejected(): void
    {
        $this->postJson('/api/bookings', $this->payload(['booking_date' => '2027-01-10']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking_date']);
    }

    public function test_booking_in_the_past_is_rejected(): void
    {
        $this->postJson('/api/bookings', $this->payload(['booking_date' => '2026-12-09']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking_date']);
    }

    public function test_start_time_that_already_passed_today_is_rejected(): void
    {
        // now = 10:00 today
        $this->postJson('/api/bookings', $this->payload([
            'booking_date' => '2026-12-10', 'start_time' => '09:00', 'end_time' => '10:00',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['start_time']);
    }

    public function test_later_slot_today_is_allowed(): void
    {
        $this->postJson('/api/bookings', $this->payload([
            'booking_date' => '2026-12-10', 'start_time' => '11:00', 'end_time' => '12:00',
        ]))->assertCreated();
    }

    // ---------------------------------------------------------------- duration

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function invalidDurations(): array
    {
        return [
            '29 minutes (too short)' => ['10:00', '10:29'],
            '2h01 (too long)' => ['10:00', '12:01'],
            '4 hours (too long)' => ['10:00', '14:00'],
        ];
    }

    #[DataProvider('invalidDurations')]
    public function test_invalid_duration_is_rejected(string $start, string $end): void
    {
        $this->postJson('/api/bookings', $this->payload(['start_time' => $start, 'end_time' => $end]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time']);
    }

    public function test_minimum_and_maximum_durations_are_allowed(): void
    {
        $this->postJson('/api/bookings', $this->payload(['start_time' => '08:00', 'end_time' => '08:30']))->assertCreated();
        $this->postJson('/api/bookings', $this->payload(['start_time' => '12:00', 'end_time' => '14:00']))->assertCreated();
    }

    // ---------------------------------------------------------------- request validation

    public function test_missing_fields_are_rejected(): void
    {
        $this->postJson('/api/bookings', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['court_id', 'booking_date', 'start_time', 'end_time']);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $this->postJson('/api/bookings', $this->payload(['start_time' => '11:00', 'end_time' => '10:00']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time']);
    }

    public function test_invalid_formats_are_rejected(): void
    {
        $this->postJson('/api/bookings', $this->payload([
            'booking_date' => '11-12-2026', 'start_time' => '10am', 'end_time' => 'noon',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['booking_date', 'start_time', 'end_time']);
    }

    public function test_unknown_court_is_rejected(): void
    {
        $this->postJson('/api/bookings', $this->payload(['court_id' => 999999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['court_id']);
    }

    public function test_client_cannot_choose_booking_user(): void
    {
        $this->postJson('/api/bookings', $this->payload(['user_id' => 999999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);

        $this->assertDatabaseCount('bookings', 0);
    }

    // ---------------------------------------------------------------- policy

    public function test_inactive_venue_does_not_accept_bookings(): void
    {
        $this->venue->update(['is_active' => false]);

        $this->postJson('/api/bookings', $this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'This venue is not accepting bookings.');

        $this->assertDatabaseCount('bookings', 0);
    }
}
