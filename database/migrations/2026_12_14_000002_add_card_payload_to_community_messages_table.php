<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('community_messages', 'card_payload')) {
                $table->json('card_payload')->nullable()->after('shared_product_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('community_messages', function (Blueprint $table) {
            if (Schema::hasColumn('community_messages', 'card_payload')) {
                $table->dropColumn('card_payload');
            }
        });
    }
};
