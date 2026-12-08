<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings')) {
            DB::statement("ALTER TABLE `bookings` MODIFY `status` ENUM('pending_payment','paid_demo','company_credit','cancelled') NOT NULL DEFAULT 'pending_payment'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            DB::table('bookings')->where('status', 'company_credit')->update(['status' => 'pending_payment']);
            DB::statement("ALTER TABLE `bookings` MODIFY `status` ENUM('pending_payment','paid_demo','cancelled') NOT NULL DEFAULT 'pending_payment'");
        }
    }
};
