<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'affiliate_status')) {
                $table->string('affiliate_status', 32)->default('active')->after('affiliate_code');
            }
            if (! Schema::hasColumn('users', 'creator_status')) {
                $table->string('creator_status', 32)->default('verified')->after('creator_specialty');
            }
        });

        if (Schema::hasTable('notification_logs')) {
            Schema::table('notification_logs', function (Blueprint $table): void {
                $table->string('channel', 32)->default('email')->change();
            });
        }

        if (! Schema::hasTable('leads')) {
            Schema::create('leads', function (Blueprint $table): void {
                $table->id();
                $table->string('source_page_slug')->nullable()->index();
                $table->string('source_page_title')->nullable();
                $table->string('form_name')->default('Form Umum')->index();
                $table->string('name');
                $table->string('email')->nullable()->index();
                $table->string('phone')->nullable()->index();
                $table->json('payload')->nullable();
                $table->string('status', 32)->default('new')->index();
                $table->text('notes')->nullable();
                $table->string('utm_source')->nullable();
                $table->string('utm_campaign')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');

        Schema::table('users', function (Blueprint $table): void {
            $cols = array_values(array_filter(['affiliate_status', 'creator_status'], fn ($c) => Schema::hasColumn('users', $c)));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
