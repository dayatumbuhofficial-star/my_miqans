<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->string('video_source', 20)->default('url')->after('type');
            $table->string('video_file_path')->nullable()->after('content_url');
            $table->longText('video_embed_code')->nullable()->after('video_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->dropColumn(['video_source', 'video_file_path', 'video_embed_code']);
        });
    }
};
