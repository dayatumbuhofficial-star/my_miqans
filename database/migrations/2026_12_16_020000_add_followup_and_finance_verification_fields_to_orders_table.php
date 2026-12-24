<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'utm_source')) {
                $table->string('utm_source', 150)->nullable();
            }

            if (! Schema::hasColumn('orders', 'utm_medium')) {
                $table->string('utm_medium', 150)->nullable()->after('utm_source');
            }

            if (! Schema::hasColumn('orders', 'utm_campaign')) {
                $table->string('utm_campaign', 150)->nullable();
            }

            if (! Schema::hasColumn('orders', 'follow_up_history')) {
                $table->json('follow_up_history')->nullable()->after('paid_at');
            }

            if (! Schema::hasColumn('orders', 'followed_up_by_id')) {
                $table->foreignId('followed_up_by_id')
                    ->nullable()
                    ->after('follow_up_history')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('orders', 'followed_up_by_name')) {
                $table->string('followed_up_by_name', 150)->nullable()->after('followed_up_by_id');
            }

            if (! Schema::hasColumn('orders', 'followed_up_at')) {
                $table->timestamp('followed_up_at')->nullable()->after('followed_up_by_name');
            }

            if (! Schema::hasColumn('orders', 'finance_verified_by')) {
                $table->foreignId('finance_verified_by')
                    ->nullable()
                    ->after('followed_up_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('orders', 'finance_verified_at')) {
                $table->timestamp('finance_verified_at')->nullable()->after('finance_verified_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            foreach (['followed_up_by_id', 'finance_verified_by'] as $fkCol) {
                if (Schema::hasColumn('orders', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }

            foreach ([
                'utm_medium',
                'follow_up_history',
                'followed_up_by_name',
                'followed_up_at',
                'finance_verified_at',
            ] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
