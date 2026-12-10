<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('creator_pages')) {
            Schema::table('creator_pages', function (Blueprint $table): void {
                if (! Schema::hasColumn('creator_pages', 'custom_styles')) {
                    $table->json('custom_styles')->nullable()->after('theme');
                }
                if (! Schema::hasColumn('creator_pages', 'shop_name')) {
                    $table->string('shop_name', 160)->nullable()->after('show_full_catalog');
                }
                if (! Schema::hasColumn('creator_pages', 'shop_banner_path')) {
                    $table->string('shop_banner_path')->nullable()->after('shop_name');
                }
                if (! Schema::hasColumn('creator_pages', 'shop_description')) {
                    $table->text('shop_description')->nullable()->after('shop_banner_path');
                }
                if (! Schema::hasColumn('creator_pages', 'shop_accent_color')) {
                    $table->string('shop_accent_color', 20)->default('#D4AF37')->after('shop_description');
                }
                if (! Schema::hasColumn('creator_pages', 'shop_featured_product_ids')) {
                    $table->json('shop_featured_product_ids')->nullable()->after('shop_accent_color');
                }
            });
        }

        if (Schema::hasTable('creator_page_blocks') && ! Schema::hasColumn('creator_page_blocks', 'meta')) {
            Schema::table('creator_page_blocks', function (Blueprint $table): void {
                $table->json('meta')->nullable()->after('badge_text');
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'compare_at_price')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->decimal('compare_at_price', 12, 2)->nullable()->after('price');
            });
        }

        if (Schema::hasTable('coupons')) {
            Schema::table('coupons', function (Blueprint $table): void {
                if (! Schema::hasColumn('coupons', 'creator_id')) {
                    $table->foreignId('creator_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('coupons', 'applicable_product_ids')) {
                    $table->json('applicable_product_ids')->nullable()->after('is_alumni_only');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('coupons')) {
            Schema::table('coupons', function (Blueprint $table): void {
                if (Schema::hasColumn('coupons', 'applicable_product_ids')) {
                    $table->dropColumn('applicable_product_ids');
                }
                if (Schema::hasColumn('coupons', 'creator_id')) {
                    $table->dropConstrainedForeignId('creator_id');
                }
            });
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'compare_at_price')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('compare_at_price');
            });
        }

        if (Schema::hasTable('creator_page_blocks') && Schema::hasColumn('creator_page_blocks', 'meta')) {
            Schema::table('creator_page_blocks', function (Blueprint $table): void {
                $table->dropColumn('meta');
            });
        }

        if (Schema::hasTable('creator_pages')) {
            Schema::table('creator_pages', function (Blueprint $table): void {
                foreach (['shop_featured_product_ids', 'shop_accent_color', 'shop_description', 'shop_banner_path', 'shop_name', 'custom_styles'] as $col) {
                    if (Schema::hasColumn('creator_pages', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
