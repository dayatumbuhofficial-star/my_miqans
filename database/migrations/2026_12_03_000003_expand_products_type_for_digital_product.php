<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `products` MODIFY COLUMN `type` VARCHAR(40) NOT NULL DEFAULT 'batch_class'");
        }
    }

    public function down(): void
    {
        // Keep VARCHAR(40) to avoid data truncation on rollback if digital_product rows exist.
    }
};
