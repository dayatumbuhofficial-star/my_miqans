<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('creator_pages') && ! Schema::hasColumn('creator_pages', 'show_full_catalog')) {
            Schema::table('creator_pages', function (Blueprint $table): void {
                $table->boolean('show_full_catalog')->default(true)->after('is_published');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('creator_pages') && Schema::hasColumn('creator_pages', 'show_full_catalog')) {
            Schema::table('creator_pages', function (Blueprint $table): void {
                $table->dropColumn('show_full_catalog');
            });
        }
    }
};
