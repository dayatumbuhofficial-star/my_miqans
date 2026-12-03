<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'product_category_id')) {
                $table->foreignId('product_category_id')
                    ->nullable()
                    ->after('type')
                    ->constrained('product_categories')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('products', 'duration_months')) {
                $table->unsignedTinyInteger('duration_months')->nullable()->after('billing_months');
            }

            if (! Schema::hasColumn('products', 'allow_full_payment')) {
                $table->boolean('allow_full_payment')->default(true)->after('duration_months');
            }

            if (! Schema::hasColumn('products', 'allow_installment')) {
                $table->boolean('allow_installment')->default(false)->after('allow_full_payment');
            }

            if (! Schema::hasColumn('products', 'digital_file_path')) {
                $table->string('digital_file_path')->nullable()->after('allow_installment');
            }

            if (! Schema::hasColumn('products', 'digital_access_url')) {
                $table->text('digital_access_url')->nullable()->after('digital_file_path');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'payment_scheme')) {
                $table->string('payment_scheme', 30)->default('full')->after('subtotal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'payment_scheme')) {
                $table->dropColumn('payment_scheme');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'product_category_id')) {
                $table->dropConstrainedForeignId('product_category_id');
            }

            foreach (['duration_months', 'allow_full_payment', 'allow_installment', 'digital_file_path', 'digital_access_url'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
