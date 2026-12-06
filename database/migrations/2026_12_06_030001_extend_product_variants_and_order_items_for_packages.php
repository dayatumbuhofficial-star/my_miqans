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
        Schema::table('product_variants', function (Blueprint $table): void {
            if (! Schema::hasColumn('product_variants', 'price')) {
                $table->decimal('price', 15, 2)->nullable()->after('name');
            }
            if (! Schema::hasColumn('product_variants', 'compare_at_price')) {
                $table->decimal('compare_at_price', 15, 2)->nullable()->after('price');
            }
            if (! Schema::hasColumn('product_variants', 'description')) {
                $table->text('description')->nullable()->after('compare_at_price');
            }
            if (! Schema::hasColumn('product_variants', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_active');
            }
            $table->string('sku')->nullable()->change();
            $table->integer('stock')->nullable()->change();
            $table->integer('weight_grams')->nullable()->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_items', 'variant_name')) {
                $table->string('variant_name')->nullable()->after('product_variant_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            if (Schema::hasColumn('order_items', 'variant_name')) {
                $table->dropColumn('variant_name');
            }
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                ['price', 'compare_at_price', 'description', 'sort_order'],
                fn (string $col): bool => Schema::hasColumn('product_variants', $col)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
