<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('affiliate_code', 40)->nullable()->unique()->after('member_qr_token');
            $table->string('bank_name', 100)->nullable()->after('affiliate_code');
            $table->string('bank_account_number', 60)->nullable()->after('bank_name');
            $table->string('bank_account_name', 120)->nullable()->after('bank_account_number');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('affiliate_commission_type', 20)->default('percent')->after('is_alumni_only');
            $table->decimal('affiliate_commission_value', 15, 2)->default(10)->after('affiliate_commission_type');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('referred_by_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('referral_code', 40)->nullable()->after('referred_by_user_id')->index();
        });

        Schema::create('affiliate_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('payout_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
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

        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('order_amount', 15, 2)->default(0);
            $table->decimal('commission_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('approved')->index();
            $table->foreignId('payout_id')->nullable()->constrained('affiliate_payouts')->nullOnDelete();
            $table->timestamps();

            $table->unique(['affiliate_user_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('affiliate_payouts');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_user_id');
            $table->dropColumn('referral_code');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['affiliate_commission_type', 'affiliate_commission_value']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['affiliate_code', 'bank_name', 'bank_account_number', 'bank_account_name']);
        });
    }
};
