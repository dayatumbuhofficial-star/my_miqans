<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_page_activity_logs')) {
            Schema::create('admin_page_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->string('page_key', 80)->index();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 40)->index();
                $table->string('description', 500);
                $table->json('meta')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_page_activity_logs');
    }
};
