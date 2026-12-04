<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            if (! Schema::hasColumn('batches', 'meeting_frequency_label')) {
                $table->string('meeting_frequency_label', 80)->default('1x Seminggu')->after('status');
            }
            if (! Schema::hasColumn('batches', 'meetings_per_week')) {
                $table->unsignedTinyInteger('meetings_per_week')->default(1)->after('meeting_frequency_label');
            }
        });

        Schema::table('learning_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('learning_sessions', 'meeting_number')) {
                $table->unsignedInteger('meeting_number')->nullable()->after('title');
            }
            if (! Schema::hasColumn('learning_sessions', 'month_number')) {
                $table->unsignedTinyInteger('month_number')->nullable()->after('meeting_number');
            }
            if (! Schema::hasColumn('learning_sessions', 'attendance_mode')) {
                $table->string('attendance_mode', 30)->default('per_meeting')->after('is_attendance_open');
            }
        });

        Schema::table('learning_materials', function (Blueprint $table) {
            if (! Schema::hasColumn('learning_materials', 'mentor_id')) {
                $table->foreignId('mentor_id')->nullable()->after('uploaded_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('learning_materials', 'attendance_token')) {
                $table->string('attendance_token', 20)->nullable()->after('body');
            }
            if (! Schema::hasColumn('learning_materials', 'is_attendance_open')) {
                $table->boolean('is_attendance_open')->default(false)->after('attendance_token');
            }
            if (! Schema::hasColumn('learning_materials', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_attendance_open');
            }
        });

        Schema::table('attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('attendances', 'learning_material_id')) {
                $table->foreignId('learning_material_id')
                    ->nullable()
                    ->after('learning_session_id')
                    ->constrained('learning_materials')
                    ->nullOnDelete();
            }

            // Ensure FK column has a standalone index before dropping the legacy unique index on MySQL
            $table->index('learning_session_id', 'attendances_session_idx');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['learning_session_id', 'user_id']);
            $table->unique(
                ['learning_session_id', 'learning_material_id', 'user_id'],
                'attendances_session_material_user_unique'
            );
        });

        if (! Schema::hasTable('mentor_profiles')) {
            Schema::create('mentor_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('specialty')->nullable();
                $table->text('bio')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_profiles');

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_session_material_user_unique');
            if (Schema::hasColumn('attendances', 'learning_material_id')) {
                $table->dropConstrainedForeignId('learning_material_id');
            }
            $table->unique(['learning_session_id', 'user_id']);
            $table->dropIndex('attendances_session_idx');
        });

        Schema::table('learning_materials', function (Blueprint $table) {
            if (Schema::hasColumn('learning_materials', 'mentor_id')) {
                $table->dropConstrainedForeignId('mentor_id');
            }
            foreach (['attendance_token', 'is_attendance_open', 'sort_order'] as $col) {
                if (Schema::hasColumn('learning_materials', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('learning_sessions', function (Blueprint $table) {
            foreach (['meeting_number', 'month_number', 'attendance_mode'] as $col) {
                if (Schema::hasColumn('learning_sessions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('batches', function (Blueprint $table) {
            foreach (['meeting_frequency_label', 'meetings_per_week'] as $col) {
                if (Schema::hasColumn('batches', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
