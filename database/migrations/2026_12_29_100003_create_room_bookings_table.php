<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 30)->unique();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->string('borrower_name');
            $table->string('organization');
            $table->string('phone', 30);
            $table->string('event_title');
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->text('security_notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['room_id', 'booking_date', 'start_time', 'end_time'], 'room_bookings_schedule_idx');
            $table->index(['booking_date', 'status'], 'room_bookings_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_bookings');
    }
};
