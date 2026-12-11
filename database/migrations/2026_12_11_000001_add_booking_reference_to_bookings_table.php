<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('booking_reference', 29)->nullable()->unique();
        });

        DB::table('bookings')
            ->whereNull('booking_reference')
            ->orderBy('id')
            ->chunkById(1000, function ($bookings): void {
                foreach ($bookings as $booking) {
                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update(['booking_reference' => 'BK-'.(string) Str::ulid()]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['booking_reference']);
            $table->dropColumn('booking_reference');
        });
    }
};
