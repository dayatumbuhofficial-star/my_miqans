<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('academic_calendar_events')) {
            Schema::create('academic_calendar_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('batch_id')->nullable()->constrained('batches')->nullOnDelete();
                $table->string('title', 200);
                $table->string('event_type', 40)->default('other');
                $table->date('event_date');
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->text('description')->nullable();
                $table->boolean('auto_notify_in_app')->default(true);
                $table->unsignedSmallInteger('notify_days_before')->default(0);
                $table->unsignedSmallInteger('spp_month_number')->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['event_date', 'event_type']);
                $table->index(['event_type', 'auto_notify_in_app', 'notified_at'], 'ace_auto_notify_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_calendar_events');
    }
};
