<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blackout_dates', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('reason');
            $table->string('scope', 20)->default('all');
            $table->timestamps();

            $table->index(['date', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blackout_dates');
    }
};
