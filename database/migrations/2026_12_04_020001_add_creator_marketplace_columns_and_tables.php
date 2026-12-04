<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('creator_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('approval_status', 30)->default('approved')->after('is_active')->index();
            $table->text('rejection_reason')->nullable()->after('approval_status');
            $table->decimal('platform_fee_percent', 5, 2)->default(20)->after('rejection_reason');
        });

        Schema::create('creator_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('payout_number', 50)->unique();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('bank_name', 100);
            $table->string('bank_account_number', 60);
            $table->string('bank_account_name', 120);
            $table->string('status', 20)->default('pending')->index();
            $table->string('transfer_proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('creator_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('gross_amount', 15, 2)->default(0);
            $table->decimal('platform_fee_percent', 5, 2)->default(20);
            $table->decimal('platform_fee_amount', 15, 2)->default(0);
            $table->decimal('net_creator_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('approved')->index();
            $table->foreignId('payout_id')->nullable()->constrained('creator_payouts')->nullOnDelete();
            $table->timestamps();

            $table->unique(['creator_id', 'product_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_earnings');
        Schema::dropIfExists('creator_payouts');

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('creator_id');
            $table->dropColumn(['approval_status', 'rejection_reason', 'platform_fee_percent']);
        });
    }
};
