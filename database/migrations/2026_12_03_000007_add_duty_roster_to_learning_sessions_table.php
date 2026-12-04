<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('learning_sessions', 'duty_roster')) {
                $table->json('duty_roster')->nullable()->after('is_attendance_open');
            }
        });
    }

    public function down(): void
    {
        Schema::table('learning_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('learning_sessions', 'duty_roster')) {
                $table->dropColumn('duty_roster');
            }
        });
    }
};
