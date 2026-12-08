<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('offers')) {
            $columns = [];
            if (! Schema::hasColumn('offers', 'provider_code')) {
                $columns[] = 'provider_code';
            }
            if (! Schema::hasColumn('offers', 'provider_offer_id')) {
                $columns[] = 'provider_offer_id';
            }
            if ($columns) {
                Schema::table('offers', function (Blueprint $table) use ($columns): void {
                    foreach ($columns as $column) {
                        $table->string($column, 190)->nullable();
                    }
                });
            }
        }

        if (Schema::hasTable('bookings')) {
            $columns = [];
            if (! Schema::hasColumn('bookings', 'supplier_code')) {
                $columns[] = 'supplier_code';
            }
            if (! Schema::hasColumn('bookings', 'supplier_booking_reference')) {
                $columns[] = 'supplier_booking_reference';
            }
            if ($columns) {
                Schema::table('bookings', function (Blueprint $table) use ($columns): void {
                    foreach ($columns as $column) {
                        $table->string($column, 190)->nullable();
                    }
                });
            }
        }

        if (Schema::hasTable('payments')) {
            $columns = [];
            if (! Schema::hasColumn('payments', 'provider_status')) {
                $columns[] = 'provider_status';
            }
            if (! Schema::hasColumn('payments', 'idempotency_key')) {
                $columns[] = 'idempotency_key';
            }
            if ($columns) {
                Schema::table('payments', function (Blueprint $table) use ($columns): void {
                    foreach ($columns as $column) {
                        $table->string($column, 190)->nullable();
                    }
                });
            }
        }

    }

    public function down(): void
    {
        // Keep provider references and event history on rollback; they are additive data.
    }
};
