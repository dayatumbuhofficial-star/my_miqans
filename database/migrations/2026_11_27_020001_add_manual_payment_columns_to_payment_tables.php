<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add manual transfer & static QRIS columns to payment_channels and proof/verification columns to payment_transactions.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('pending', 'waiting_verification', 'paid', 'expired', 'cancelled') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE payment_transactions MODIFY COLUMN status ENUM('pending', 'waiting_verification', 'paid', 'failed', 'expired') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('payment_channels', function (Blueprint $table): void {
            $table->boolean('is_manual')->default(false)->after('fee_percent');
            $table->string('account_name')->nullable()->after('is_manual');
            $table->string('account_number')->nullable()->after('account_name');
            $table->string('qris_image_path')->nullable()->after('account_number');
            $table->text('instructions')->nullable()->after('qris_image_path');
        });

        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->string('proof_image_path')->nullable()->after('payload');
            $table->foreignId('verified_by')->nullable()->after('proof_image_path')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->text('rejection_reason')->nullable()->after('verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'proof_image_path',
                'verified_at',
                'rejection_reason',
            ]);
        });

        Schema::table('payment_channels', function (Blueprint $table): void {
            $table->dropColumn([
                'is_manual',
                'account_name',
                'account_number',
                'qris_image_path',
                'instructions',
            ]);
        });
    }
};
