<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ktp_number', 64)->nullable()->after('bank_account_name');
            $table->string('ktp_image_path')->nullable()->after('ktp_number');
            $table->text('creator_bio')->nullable()->after('ktp_image_path');
            $table->string('creator_specialty', 160)->nullable()->after('creator_bio');
        });

        Schema::create('creator_pixels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('platform', 40)->index();
            $table->string('pixel_id')->nullable();
            $table->longText('header_script')->nullable();
            $table->longText('footer_script')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_pixels');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ktp_number', 'ktp_image_path', 'creator_bio', 'creator_specialty']);
        });
    }
};
