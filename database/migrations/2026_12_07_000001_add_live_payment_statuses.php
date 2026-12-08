<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'status')) {
            DB::statement("ALTER TABLE `bookings` MODIFY `status` ENUM('pending_payment','paid_demo','paid','company_credit','cancelled') NOT NULL DEFAULT 'pending_payment'");
        }
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'status')) {
            DB::statement("ALTER TABLE `payments` MODIFY `status` ENUM('pending','paid_demo','paid','failed','refunded') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        // Keep live payment statuses in the schema so recorded transactions remain valid.
    }
};
