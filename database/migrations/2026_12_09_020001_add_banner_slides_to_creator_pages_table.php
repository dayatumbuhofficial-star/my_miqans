<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('creator_pages')) {
            Schema::table('creator_pages', function (Blueprint $table): void {
                if (! Schema::hasColumn('creator_pages', 'banner_mode')) {
                    $table->string('banner_mode', 20)->default('single')->after('banner_path');
                }
                if (! Schema::hasColumn('creator_pages', 'banner_slides')) {
                    $table->json('banner_slides')->nullable()->after('banner_mode');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('creator_pages')) {
            Schema::table('creator_pages', function (Blueprint $table): void {
                if (Schema::hasColumn('creator_pages', 'banner_slides')) {
                    $table->dropColumn('banner_slides');
                }
                if (Schema::hasColumn('creator_pages', 'banner_mode')) {
                    $table->dropColumn('banner_mode');
                }
            });
        }
    }
};
