<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('affiliate_profiles')) {
            Schema::create('affiliate_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('channel_type', 60)->default('user_affiliate')->index();
                $table->boolean('is_manual')->default(false)->index();
                $table->string('referral_code', 80)->unique();
                $table->string('status', 30)->default('pending')->index();
                $table->string('ktp_path')->nullable();
                $table->string('nik', 32)->nullable();
                $table->json('social_media_accounts')->nullable();
                $table->timestamp('agreed_rules_at')->nullable();
                $table->timestamp('agreed_commission_at')->nullable();
                $table->decimal('commission_rate', 5, 2)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('affiliate_products')) {
            Schema::create('affiliate_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('affiliate_profile_id')->constrained('affiliate_profiles')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->decimal('custom_commission_rate', 5, 2)->nullable();
                $table->timestamps();

                $table->unique(['affiliate_profile_id', 'product_id'], 'aff_profile_product_unique');
            });
        }

        if (! Schema::hasTable('affiliate_visits')) {
            Schema::create('affiliate_visits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('affiliate_profile_id')->constrained('affiliate_profiles')->cascadeOnDelete();
                $table->string('referral_code', 80)->index();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->text('landing_url')->nullable();
                $table->string('utm_source')->nullable();
                $table->string('utm_medium')->nullable();
                $table->string('utm_campaign')->nullable();
                $table->string('utm_content')->nullable();
                $table->string('utm_term')->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'affiliate_profile_id')) {
                    $table->foreignId('affiliate_profile_id')
                        ->nullable()
                        ->after('referred_by_user_id')
                        ->constrained('affiliate_profiles')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('orders', 'utm_source')) {
                    $table->string('utm_source')->nullable();
                }
                if (! Schema::hasColumn('orders', 'utm_medium')) {
                    $table->string('utm_medium')->nullable();
                }
                if (! Schema::hasColumn('orders', 'utm_campaign')) {
                    $table->string('utm_campaign')->nullable();
                }
                if (! Schema::hasColumn('orders', 'utm_content')) {
                    $table->string('utm_content')->nullable()->after('utm_campaign');
                }
                if (! Schema::hasColumn('orders', 'utm_term')) {
                    $table->string('utm_term')->nullable()->after('utm_content');
                }
            });
        }

        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table) {
                if (! Schema::hasColumn('leads', 'affiliate_profile_id')) {
                    $table->foreignId('affiliate_profile_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('affiliate_profiles')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('leads', 'referral_code')) {
                    $table->string('referral_code', 80)->nullable()->index()->after('affiliate_profile_id');
                }
                if (! Schema::hasColumn('leads', 'utm_source')) {
                    $table->string('utm_source')->nullable();
                }
                if (! Schema::hasColumn('leads', 'utm_medium')) {
                    $table->string('utm_medium')->nullable()->after('utm_source');
                }
                if (! Schema::hasColumn('leads', 'utm_campaign')) {
                    $table->string('utm_campaign')->nullable();
                }
                if (! Schema::hasColumn('leads', 'utm_content')) {
                    $table->string('utm_content')->nullable()->after('utm_campaign');
                }
                if (! Schema::hasColumn('leads', 'utm_term')) {
                    $table->string('utm_term')->nullable()->after('utm_content');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table) {
                if (Schema::hasColumn('leads', 'affiliate_profile_id')) {
                    $table->dropConstrainedForeignId('affiliate_profile_id');
                }
                foreach (['referral_code', 'utm_medium', 'utm_content', 'utm_term'] as $col) {
                    if (Schema::hasColumn('leads', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'affiliate_profile_id')) {
                    $table->dropConstrainedForeignId('affiliate_profile_id');
                }
                foreach (['utm_content', 'utm_term'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('affiliate_visits');
        Schema::dropIfExists('affiliate_products');
        Schema::dropIfExists('affiliate_profiles');
    }
};
