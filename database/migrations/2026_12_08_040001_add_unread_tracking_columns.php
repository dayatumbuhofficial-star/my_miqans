<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('community_group_members') && ! Schema::hasColumn('community_group_members', 'last_read_at')) {
            Schema::table('community_group_members', function (Blueprint $table): void {
                $table->timestamp('last_read_at')->nullable()->after('joined_at');
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'social_hub_last_seen_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('social_hub_last_seen_at')->nullable()->after('avatar_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('community_group_members') && Schema::hasColumn('community_group_members', 'last_read_at')) {
            Schema::table('community_group_members', function (Blueprint $table): void {
                $table->dropColumn('last_read_at');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'social_hub_last_seen_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('social_hub_last_seen_at');
            });
        }
    }
};
