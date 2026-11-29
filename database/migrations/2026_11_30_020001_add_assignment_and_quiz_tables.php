<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'type')) {
                $table->string('type', 32)->default('offline')->after('title');
            }
            if (! Schema::hasColumn('exams', 'duration_minutes')) {
                $table->unsignedInteger('duration_minutes')->nullable()->after('max_score');
            }
            if (! Schema::hasColumn('exams', 'passing_score')) {
                $table->decimal('passing_score', 5, 2)->default(70.00)->after('duration_minutes');
            }
            if (! Schema::hasColumn('exams', 'is_published')) {
                $table->boolean('is_published')->default(true)->after('due_at');
            }
        });

        if (! Schema::hasTable('exam_questions')) {
            Schema::create('exam_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->text('question_text');
                $table->text('option_a');
                $table->text('option_b');
                $table->text('option_c');
                $table->text('option_d');
                $table->string('correct_option', 4)->default('a'); // a, b, c, d
                $table->unsignedInteger('points')->default(10);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['exam_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('exam_submissions')) {
            Schema::create('exam_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('enrollment_id')->constrained('enrollments')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->longText('submission_text')->nullable();
                $table->text('submission_url')->nullable();
                $table->string('attachment_path')->nullable();
                $table->json('answers_json')->nullable();
                $table->decimal('auto_score', 5, 2)->nullable();
                $table->string('status', 32)->default('submitted'); // submitted, graded
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'user_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_submissions');
        Schema::dropIfExists('exam_questions');

        Schema::table('exams', function (Blueprint $table) {
            $columns = array_filter(
                ['type', 'duration_minutes', 'passing_score', 'is_published'],
                fn (string $col): bool => Schema::hasColumn('exams', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
