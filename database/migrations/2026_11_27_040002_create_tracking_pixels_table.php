<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for unlimited multi-platform Tracking Pixels & Tag Managers.
     */
    public function up(): void
    {
        Schema::create('tracking_pixels', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('platform')->index(); // google_tag_manager, meta_pixel, tiktok_pixel, snackvideo_pixel, google_analytics, custom
            $table->string('pixel_id')->nullable();
            $table->longText('header_script')->nullable();
            $table->longText('footer_script')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracking_pixels');
    }
};
