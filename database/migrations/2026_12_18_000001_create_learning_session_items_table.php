<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('learning_session_items')) {
            Schema::create('learning_session_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('learning_session_id')
                    ->constrained('learning_sessions')
                    ->cascadeOnDelete();
                $table->unsignedInteger('sort_order')->default(1);
                $table->string('title');
                $table->foreignId('mentor_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('start_time', 20)->nullable();
                $table->unsignedSmallInteger('duration_minutes')->nullable();
                $table->string('meeting_url', 500)->nullable();
                $table->string('material_url', 500)->nullable();
                $table->string('attachment_path')->nullable();
                $table->text('summary')->nullable();
                $table->boolean('is_completed')->default(false);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['learning_session_id', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_session_items');
    }
};
