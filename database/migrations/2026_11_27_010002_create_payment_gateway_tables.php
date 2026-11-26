<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Modul 2: Multi-Payment Gateway (Modular / Pluggable).
     */
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('driver_class');
            $table->enum('mode', ['sandbox', 'production'])->default('sandbox');
            $table->text('credentials')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payment_channels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_gateway_id')->constrained('payment_gateways')->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->decimal('fee_flat', 15, 2)->default(0);
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['payment_gateway_id', 'code']);
        });

        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_code')->unique();
            $table->morphs('payable');
            $table->foreignId('payment_gateway_id')->constrained('payment_gateways')->cascadeOnDelete();
            $table->foreignId('payment_channel_id')->nullable()->constrained('payment_channels')->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['pending', 'waiting_verification', 'paid', 'failed', 'expired'])->default('pending');
            $table->text('payment_url')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payment_channels');
        Schema::dropIfExists('payment_gateways');
    }
};
