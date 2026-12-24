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
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'crm_pic_id')) {
                $table->foreignId('crm_pic_id')
                    ->nullable()
                    ->after('phone')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'crm_source')) {
                $table->string('crm_source', 100)
                    ->nullable()
                    ->after('crm_pic_id')
                    ->index();
            }

            if (! Schema::hasColumn('users', 'crm_quality')) {
                $table->string('crm_quality', 30)
                    ->nullable()
                    ->after('crm_source')
                    ->index();
            }

            if (! Schema::hasColumn('users', 'crm_assigned_at')) {
                $table->timestamp('crm_assigned_at')
                    ->nullable()
                    ->after('crm_quality');
            }
        });

        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table): void {
                if (! Schema::hasColumn('leads', 'crm_pic_id')) {
                    $table->foreignId('crm_pic_id')
                        ->nullable()
                        ->after('utm_campaign')
                        ->constrained('users')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('leads', 'crm_source')) {
                    $table->string('crm_source', 100)
                        ->nullable()
                        ->after('crm_pic_id')
                        ->index();
                }

                if (! Schema::hasColumn('leads', 'crm_quality')) {
                    $table->string('crm_quality', 30)
                        ->nullable()
                        ->after('crm_source')
                        ->index();
                }

                if (! Schema::hasColumn('leads', 'crm_assigned_at')) {
                    $table->timestamp('crm_assigned_at')
                        ->nullable()
                        ->after('crm_quality');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table): void {
                if (Schema::hasColumn('leads', 'crm_pic_id')) {
                    $table->dropConstrainedForeignId('crm_pic_id');
                }
                foreach (['crm_source', 'crm_quality', 'crm_assigned_at'] as $col) {
                    if (Schema::hasColumn('leads', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'crm_pic_id')) {
                $table->dropConstrainedForeignId('crm_pic_id');
            }
            foreach (['crm_source', 'crm_quality', 'crm_assigned_at'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
