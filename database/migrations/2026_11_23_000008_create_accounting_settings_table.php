<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('accounting_settings');
    }

    public function up(): void
    {
        Schema::create('accounting_settings', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->unsignedTinyInteger('id');
            $table->string('seller_name', 190)->default('');
            $table->string('seller_vat_number', 20)->default('');
            $table->string('commercial_registration', 30)->default('');
            $table->string('seller_address', 250)->default('');
            $table->string('seller_city', 100)->default('');
            $table->string('country', 100)->default('المملكة العربية السعودية');
            $table->decimal('standard_vat_rate', 5, 2)->default('15.00');
            $table->string('invoice_prefix', 12)->default('INV');
            $table->string('purchase_prefix', 12)->default('PUR');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->primary('id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_settings');
    }
};
