<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Modul 5: Operasional Internal (GA, HRD) & Marketing.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->integer('quantity');
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->enum('division', ['operasional', 'program', 'marketing']);
            $table->string('job_title');
            $table->string('phone')->nullable();
            $table->date('joined_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('content_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->enum('platform', ['instagram', 'tiktok', 'youtube', 'threads', 'website']);
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('brief')->nullable();
            $table->text('asset_url')->nullable();
            $table->date('scheduled_date')->nullable();
            $table->enum('status', ['draft', 'review', 'approved', 'published'])->default('draft');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_plans');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('stock_movements');
    }
};
