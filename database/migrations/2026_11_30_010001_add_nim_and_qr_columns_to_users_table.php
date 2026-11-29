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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nim')) {
                $table->string('nim', 32)->nullable()->unique()->after('email');
            }

            if (! Schema::hasColumn('users', 'member_qr_token')) {
                $table->string('member_qr_token', 64)->nullable()->unique()->after('nim');
            }

            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable()->after('member_qr_token');
            }

            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 32)->nullable()->after('avatar_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['nim', 'member_qr_token', 'avatar_path', 'phone'],
                fn (string $col): bool => Schema::hasColumn('users', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
