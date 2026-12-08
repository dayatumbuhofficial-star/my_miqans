<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('social_posts')) {
            Schema::create('social_posts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('content');
                $table->string('image_path')->nullable();
                $table->string('category', 50)->default('Diskusi');
                $table->boolean('is_pinned')->default(false);
                $table->unsignedInteger('likes_count')->default(0);
                $table->unsignedInteger('comments_count')->default(0);
                $table->unsignedInteger('shares_count')->default(0);
                $table->timestamps();

                $table->index(['is_pinned', 'created_at']);
                $table->index(['category', 'created_at']);
            });
        }

        if (! Schema::hasTable('social_post_likes')) {
            Schema::create('social_post_likes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('social_post_id')->constrained('social_posts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['social_post_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('social_post_comments')) {
            Schema::create('social_post_comments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('social_post_id')->constrained('social_posts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();

                $table->index(['social_post_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('user_follows')) {
            Schema::create('user_follows', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('following_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['follower_id', 'following_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_follows');
        Schema::dropIfExists('social_post_comments');
        Schema::dropIfExists('social_post_likes');
        Schema::dropIfExists('social_posts');
    }
};
