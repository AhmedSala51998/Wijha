<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('booking_services');
    }

    public function up(): void
    {
        Schema::create('booking_services', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('user_id');
            $table->string('service_type', 20);
            $table->string('status', 24)->default('requested');
            $table->longText('payload');
            $table->decimal('quoted_total', 12, 2)->default('0.00');
            $table->decimal('fee', 12, 2)->default('0.00');
            $table->decimal('refund_amount', 12, 2)->default('0.00');
            $table->text('staff_note')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent();

            $table->index(['booking_id', 'status'], 'booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_services');
    }
};
