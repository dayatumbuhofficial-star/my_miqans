<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('creator_pages')) {
            Schema::create('creator_pages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('slug', 120)->unique();
                $table->string('display_name', 160);
                $table->string('tagline', 200)->nullable();
                $table->text('about_me')->nullable();
                $table->string('avatar_path')->nullable();
                $table->string('banner_path')->nullable();
                $table->string('theme', 40)->default('navy_gold');
                $table->json('social_links')->nullable();
                $table->boolean('is_published')->default(true);
                $table->unsignedBigInteger('views_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('creator_page_blocks')) {
            Schema::create('creator_page_blocks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('creator_page_id')->constrained('creator_pages')->cascadeOnDelete();
                $table->string('block_type', 40);
                $table->string('title', 200);
                $table->string('subtitle', 500)->nullable();
                $table->string('url', 1000)->nullable();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('thumbnail_path')->nullable();
                $table->string('badge_text', 80)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['creator_page_id', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_page_blocks');
        Schema::dropIfExists('creator_pages');
    }
};
