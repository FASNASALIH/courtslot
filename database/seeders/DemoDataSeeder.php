<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Demo data that exercises every branch of the reports:
 *  - all four categories (A, B, C, D)
 *  - a TIE (two venues with the same count -> same dense rank)
 *  - a venue with zero bookings (must still appear in reports)
 *  - cancelled bookings (every 9th booking) which must NOT be counted
 *
 * Confirmed bookings in the current month:
 *   Smash Arena 16 (A), Rally Point 11 (B), Shuttle Hub 11 (B, tie),
 *   Net Zone 7 (C), Court Corner 3 (D), New Venue 0 (D)
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $users = collect([
            User::factory()->create([
                'name' => 'Demo Player',
                'email' => 'player@example.com',
                'phone' => '9999999999',
            ]),
        ])->merge(User::factory()->count(9)->create());

        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = $thisMonth->copy()->subMonth();

        // [venue name, number of courts, bookings to generate this month]
        $venues = [
            ['Smash Arena', 4, 18],
            ['Rally Point', 3, 12],
            ['Shuttle Hub', 3, 12],
            ['Net Zone', 2, 7],
            ['Court Corner', 2, 3],
            ['New Venue', 2, 0],
        ];

        foreach ($venues as [$name, $courtCount, $target]) {
            $venue = Venue::factory()->create([
                'name' => $name,
                'open_time' => '06:00:00',
                'close_time' => '22:00:00',
            ]);

            $courts = [];
            for ($n = 1; $n <= $courtCount; $n++) {
                $courts[] = Court::factory()->for($venue)->create(['name' => "Court {$n}"]);
            }

            $this->seedMonth($courts, $users, $thisMonth, $target);
            $this->seedMonth($courts, $users, $lastMonth, max(0, $target - 4));
        }
    }

    /**
     * Creates $count one-hour bookings in the given month without overlaps:
     * each booking gets its own unique (court, day, hour) combination.
     *
     * @param  array<int, Court>  $courts
     */
    private function seedMonth(array $courts, Collection $users, Carbon $month, int $count): void
    {
        $courtCount = count($courts);
        $slotsPerDay = $courtCount * 4; // 4 one-hour slots (07:00-11:00) per court per day

        for ($k = 0; $k < $count; $k++) {
            $day = 1 + intdiv($k, $slotsPerDay);
            $slot = $k % $slotsPerDay;
            $court = $courts[$slot % $courtCount];
            $hour = 7 + intdiv($slot, $courtCount);

            Booking::query()->create([
                'user_id' => $users->random()->id,
                'court_id' => $court->id,
                'booking_date' => $month->copy()->day($day)->toDateString(),
                'start_time' => sprintf('%02d:00:00', $hour),
                'end_time' => sprintf('%02d:00:00', $hour + 1),
                'status' => $k % 9 === 8 ? BookingStatus::Cancelled : BookingStatus::Confirmed,
            ]);
        }
    }
}
