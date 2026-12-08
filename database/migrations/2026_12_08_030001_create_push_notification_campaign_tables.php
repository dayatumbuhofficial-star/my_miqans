<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_campaigns')) {
            Schema::create('notification_campaigns', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->string('category', 60)->default('umum');
                $table->string('audience_type', 60);
                $table->json('audience_filter')->nullable();
                $table->string('message_title');
                $table->text('message_body');
                $table->string('cta_label', 120)->nullable();
                $table->string('cta_url', 500)->nullable();
                $table->json('channels');
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('read_count')->default(0);
                $table->unsignedInteger('click_count')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['category', 'sent_at']);
                $table->index('sent_at');
            });
        }

        if (! Schema::hasTable('notification_campaign_recipients')) {
            Schema::create('notification_campaign_recipients', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('campaign_id')->constrained('notification_campaigns')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('recipient_name', 160);
                $table->string('recipient_email', 160)->nullable();
                $table->string('recipient_phone', 40)->nullable();
                $table->string('tracking_token', 64)->unique();
                $table->json('channel_statuses')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamp('clicked_at')->nullable();
                $table->timestamps();

                $table->index(['campaign_id', 'read_at']);
                $table->index(['campaign_id', 'clicked_at']);
            });
        }

        if (! Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('endpoint');
                $table->string('public_key', 255)->nullable();
                $table->string('auth_token', 255)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamps();

                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('notification_campaign_recipients');
        Schema::dropIfExists('notification_campaigns');
    }
};
