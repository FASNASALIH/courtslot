<?php

namespace Tests\Feature;

use App\Actions\Bookings\ReserveSlotAction;
use App\DataTransferObjects\CreateBookingData;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Concurrency;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Real race test: several separate PHP processes try to book the SAME slot at once.
 * Needs MySQL/PostgreSQL (SQLite ignores row locks), so it skips itself on SQLite.
 */
#[Group('concurrency')]
class ReserveSlotConcurrencyTest extends TestCase
{
    // Commits for real (RefreshDatabase wraps each test in a transaction,
    // which the other processes could not see). It TRUNCATES the tables,
    // so only ever point it at a separate test database.
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb', 'pgsql'], true)) {
            $this->markTestSkipped('Needs MySQL/PostgreSQL: SQLite ignores row locks.');
        }
    }

    public function test_only_one_of_many_simultaneous_requests_gets_the_slot(): void
    {
        $courtId = Court::factory()->for(Venue::factory()->create())->create()->id;
        $userIds = User::factory()->count(8)->create()->pluck('id')->all();
        $date = now('Asia/Kolkata')->addDay()->toDateString();

       $tasks = [];

foreach ($userIds as $userId) {
    $tasks[] = static function () use ($userId, $courtId, $date): string {
        try {
            app(ReserveSlotAction::class)->execute(
                new CreateBookingData($userId, $courtId, $date, '10:00:00', '11:00:00')
            );

            return 'created';
        } catch (SlotUnavailableException) {
            return 'conflict';
        }
    };
}

        $results = array_count_values(Concurrency::run($tasks));

        $this->assertSame(1, $results['created'] ?? 0);
        $this->assertSame(7, $results['conflict'] ?? 0);
        $this->assertSame(1, Booking::where('court_id', $courtId)->count());
    }
}