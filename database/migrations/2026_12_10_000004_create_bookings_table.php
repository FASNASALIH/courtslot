<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: booking history must never disappear because a user/court was deleted.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('confirmed'); // confirmed | cancelled
            $table->timestamps();

            // Required indexes.
            // 1) per-court calendar lookups
            $table->index(['court_id', 'booking_date']);
            // 2) date-range scans used by the monthly reports
            $table->index('booking_date');
            // 3) the overlap check (court + date + time range) is answered from this index alone
            $table->index(['court_id', 'booking_date', 'start_time', 'end_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
