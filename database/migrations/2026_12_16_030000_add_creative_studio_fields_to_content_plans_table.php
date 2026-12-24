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
        if (! Schema::hasTable('content_plans')) {
            return;
        }

        Schema::table('content_plans', function (Blueprint $table): void {
            if (! Schema::hasColumn('content_plans', 'platforms')) {
                $table->json('platforms')->nullable()->after('platform');
            }

            if (! Schema::hasColumn('content_plans', 'content_format')) {
                $table->string('content_format', 40)->nullable()->after('platforms');
            }

            if (! Schema::hasColumn('content_plans', 'copywriter_id')) {
                $table->foreignId('copywriter_id')
                    ->nullable()
                    ->after('pic_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('content_plans', 'copywriting_text')) {
                $table->longText('copywriting_text')->nullable()->after('brief');
            }

            if (! Schema::hasColumn('content_plans', 'reference_links')) {
                $table->text('reference_links')->nullable()->after('asset_url');
            }

            if (! Schema::hasColumn('content_plans', 'reference_attachments')) {
                $table->json('reference_attachments')->nullable()->after('reference_links');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('content_plans')) {
            return;
        }

        Schema::table('content_plans', function (Blueprint $table): void {
            if (Schema::hasColumn('content_plans', 'copywriter_id')) {
                $table->dropConstrainedForeignId('copywriter_id');
            }

            foreach (['platforms', 'content_format', 'copywriting_text', 'reference_links', 'reference_attachments'] as $col) {
                if (Schema::hasColumn('content_plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
