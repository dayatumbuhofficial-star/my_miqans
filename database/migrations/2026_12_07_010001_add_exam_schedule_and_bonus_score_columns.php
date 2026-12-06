<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table): void {
            if (! Schema::hasColumn('exams', 'learning_session_id')) {
                $table->foreignId('learning_session_id')
                    ->nullable()
                    ->after('batch_id')
                    ->constrained('learning_sessions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('exams', 'available_from')) {
                $table->timestamp('available_from')
                    ->nullable()
                    ->after('passing_score');
            }
        });

        Schema::table('student_grades', function (Blueprint $table): void {
            if (! Schema::hasColumn('student_grades', 'bonus_score')) {
                $table->decimal('bonus_score', 6, 2)->default(0)->after('score');
            }
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            if (! Schema::hasColumn('enrollments', 'bonus_score')) {
                $table->decimal('bonus_score', 6, 2)->default(0)->after('status');
            }
            if (! Schema::hasColumn('enrollments', 'bonus_notes')) {
                $table->text('bonus_notes')->nullable()->after('bonus_score');
            }
        });

        Schema::table('certificates', function (Blueprint $table): void {
            if (! Schema::hasColumn('certificates', 'bonus_score')) {
                $table->decimal('bonus_score', 6, 2)->default(0)->after('final_score');
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            if (Schema::hasColumn('certificates', 'bonus_score')) {
                $table->dropColumn('bonus_score');
            }
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $cols = array_values(array_filter(['bonus_score', 'bonus_notes'], fn ($c) => Schema::hasColumn('enrollments', $c)));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('student_grades', function (Blueprint $table): void {
            if (Schema::hasColumn('student_grades', 'bonus_score')) {
                $table->dropColumn('bonus_score');
            }
        });

        Schema::table('exams', function (Blueprint $table): void {
            if (Schema::hasColumn('exams', 'learning_session_id')) {
                $table->dropConstrainedForeignId('learning_session_id');
            }
            if (Schema::hasColumn('exams', 'available_from')) {
                $table->dropColumn('available_from');
            }
        });
    }
};
