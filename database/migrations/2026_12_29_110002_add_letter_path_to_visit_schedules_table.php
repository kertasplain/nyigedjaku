<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visit_schedules', function (Blueprint $table) {
            $table->string('letter_path')->nullable()->after('purpose');
        });
    }

    public function down(): void
    {
        Schema::table('visit_schedules', function (Blueprint $table) {
            $table->dropColumn('letter_path');
        });
    }
};
