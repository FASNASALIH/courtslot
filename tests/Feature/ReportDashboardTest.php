<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bonus UI - GET /reports
 */
class ReportDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const PERIOD = '?month=12&year=2026';

    private function court(string $venueName, string $courtName = 'Court 1'): Court
    {
        $venue = Venue::factory()->create(['name' => $venueName]);

        return Court::factory()->for($venue)->create(['name' => $courtName]);
    }

    private function booking(Court $court, User $user, string $date = '2026-12-05', bool $cancelled = false): Booking
    {
        $factory = Booking::factory()->for($court);

        if ($cancelled) {
            $factory = $factory->cancelled();
        }

        return $factory->create(['user_id' => $user->id, 'booking_date' => $date]);
    }

    public function test_dashboard_shows_venues_counts_and_ranking(): void
    {
        $court = $this->court('Smash Arena');
        Booking::factory()->count(3)->for($court)->create([
            'user_id' => User::factory()->create()->id,
            'booking_date' => '2026-12-05',
        ]);

        $this->get('/reports'.self::PERIOD)
            ->assertOk()
            ->assertSee('Smash Arena')
            ->assertSee('December 2026')
            ->assertSee('Performance ranking');
    }

    public function test_dashboard_rejects_an_invalid_month(): void
    {
        $this->get('/reports?month=13&year=2026')->assertSessionHasErrors('month');
    }

    public function test_dashboard_lists_bookings_with_user_court_and_venue(): void
    {
        $court = $this->court('Smash Arena', 'Court 7');
        $user = User::factory()->create(['name' => 'Asha Nair']);
        $booking = $this->booking($court, $user);

        $this->get('/reports'.self::PERIOD)
            ->assertOk()
            ->assertSee('Asha Nair')
            ->assertSee('Court 7')
            ->assertSee($booking->booking_reference)
            ->assertViewHas('bookings', fn ($bookings) => $bookings->total() === 1);
    }

    public function test_summary_totals_separate_confirmed_and_cancelled(): void
    {
        $court = $this->court('Smash Arena');
        $user = User::factory()->create();
        $this->booking($court, $user);
        $this->booking($court, $user);
        $this->booking($court, $user, cancelled: true);

        $this->get('/reports'.self::PERIOD)
            ->assertOk()
            ->assertViewHas('totals', ['confirmed' => 2, 'cancelled' => 1]);
    }

    public function test_bookings_can_be_filtered_by_status(): void
    {
        $court = $this->court('Smash Arena');
        $user = User::factory()->create();
        $this->booking($court, $user);
        $this->booking($court, $user, cancelled: true);

        $this->get('/reports'.self::PERIOD.'&status=cancelled')
            ->assertOk()
            ->assertSee('name="status"', false)
            ->assertSee('value="cancelled" selected', false)
            ->assertViewHas('bookings', fn ($bookings) => $bookings->total() === 1);
    }

    public function test_bookings_can_be_filtered_by_venue(): void
    {
        $user = User::factory()->create();
        $smash = $this->court('Smash Arena');
        $rally = $this->court('Rally Point');
        $this->booking($smash, $user);
        $this->booking($smash, $user);
        $this->booking($rally, $user);

        $this->get('/reports'.self::PERIOD.'&venue_id='.$smash->venue_id)
            ->assertOk()
            ->assertViewHas('bookings', fn ($bookings) => $bookings->total() === 2)
            ->assertViewHas('totals', ['confirmed' => 2, 'cancelled' => 0]);
    }

    public function test_only_bookings_of_the_selected_month_are_listed(): void
    {
        $court = $this->court('Smash Arena');
        $user = User::factory()->create();
        $this->booking($court, $user, '2026-12-05');
        $this->booking($court, $user, '2026-11-20');

        $this->get('/reports'.self::PERIOD)
            ->assertOk()
            ->assertViewHas('bookings', fn ($bookings) => $bookings->total() === 1);
    }

    public function test_bookings_are_paginated(): void
    {
        $court = $this->court('Smash Arena');
        $user = User::factory()->create();

        foreach (range(1, 12) as $day) {
            $this->booking($court, $user, sprintf('2026-12-%02d', $day));
        }

        $this->get('/reports'.self::PERIOD.'&bookings_page=2')
            ->assertOk()
            ->assertViewHas('bookings', fn ($bookings) => $bookings->total() === 12
                && $bookings->currentPage() === 2
                && $bookings->count() === 2);
    }

    public function test_invalid_status_and_venue_are_rejected(): void
    {
        $this->get('/reports'.self::PERIOD.'&status=pending')->assertSessionHasErrors('status');
        $this->get('/reports'.self::PERIOD.'&venue_id=999999')->assertSessionHasErrors('venue_id');
    }

   
}