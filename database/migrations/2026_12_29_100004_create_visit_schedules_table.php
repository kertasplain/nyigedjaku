<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('visit_code', 30)->unique();
            $table->string('institution_name');
            $table->string('pic_name');
            $table->string('phone', 30);
            $table->date('visit_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('estimated_visitors');
            $table->unsignedInteger('actual_visitors')->nullable();
            $table->text('purpose');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->text('security_notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['visit_date', 'start_time', 'end_time'], 'visit_schedules_schedule_idx');
            $table->index(['visit_date', 'status'], 'visit_schedules_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_schedules');
    }
};
