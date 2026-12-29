<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->string('recipient_phone', 30);
            $table->string('event', 30);
            $table->text('message');
            $table->string('status', 20)->default('pending')->index();
            $table->text('response_body')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id'], 'notification_logs_notifiable_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
