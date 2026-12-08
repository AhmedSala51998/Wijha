<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table): void {
            $table->index('travel_date', 'idx_bookings_travel_date');
            $table->index('created_at', 'idx_bookings_created_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex('idx_bookings_travel_date');
            $table->dropIndex('idx_bookings_created_at');
        });
    }
};
