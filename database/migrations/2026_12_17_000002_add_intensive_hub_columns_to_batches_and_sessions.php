<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('batches')) {
            Schema::table('batches', function (Blueprint $table) {
                if (! Schema::hasColumn('batches', 'is_open_registration')) {
                    $table->boolean('is_open_registration')->default(true)->after('status')->index();
                }
                if (! Schema::hasColumn('batches', 'duration_months')) {
                    $table->unsignedInteger('duration_months')->default(6)->after('is_open_registration');
                }
                if (! Schema::hasColumn('batches', 'registration_fee')) {
                    $table->decimal('registration_fee', 12, 2)->default(0)->after('duration_months');
                }
                if (! Schema::hasColumn('batches', 'monthly_tuition_fee')) {
                    $table->decimal('monthly_tuition_fee', 12, 2)->default(0)->after('registration_fee');
                }
                if (! Schema::hasColumn('batches', 'tuition_due_day')) {
                    $table->unsignedTinyInteger('tuition_due_day')->default(5)->after('monthly_tuition_fee');
                }
                if (! Schema::hasColumn('batches', 'tuition_schedule')) {
                    $table->json('tuition_schedule')->nullable()->after('tuition_due_day');
                }
                if (! Schema::hasColumn('batches', 'community_group_id')) {
                    $table->foreignId('community_group_id')
                        ->nullable()
                        ->after('tuition_schedule')
                        ->constrained('community_groups')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('learning_sessions')) {
            Schema::table('learning_sessions', function (Blueprint $table) {
                if (! Schema::hasColumn('learning_sessions', 'is_completed')) {
                    $table->boolean('is_completed')->default(false)->after('is_attendance_open')->index();
                }
                if (! Schema::hasColumn('learning_sessions', 'completed_at')) {
                    $table->timestamp('completed_at')->nullable()->after('is_completed');
                }
                if (! Schema::hasColumn('learning_sessions', 'zoom_url')) {
                    $table->string('zoom_url', 500)->nullable()->after('description');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('learning_sessions')) {
            Schema::table('learning_sessions', function (Blueprint $table) {
                foreach (['completed_at', 'is_completed', 'zoom_url'] as $col) {
                    if (Schema::hasColumn('learning_sessions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('batches')) {
            Schema::table('batches', function (Blueprint $table) {
                if (Schema::hasColumn('batches', 'community_group_id')) {
                    $table->dropConstrainedForeignId('community_group_id');
                }
                foreach (['tuition_schedule', 'tuition_due_day', 'monthly_tuition_fee', 'registration_fee', 'duration_months', 'is_open_registration'] as $col) {
                    if (Schema::hasColumn('batches', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
