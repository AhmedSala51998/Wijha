<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasTable('public_url_slugs');
    }

    public function up(): void
    {
        Schema::create('public_url_slugs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'ascii';
            $table->collation = 'ascii_bin';
            $table->bigIncrements('id');
            $table->string('resource', 48);
            $table->unsignedBigInteger('record_id');
            $table->char('slug', 40);
            $table->unique(['resource', 'record_id'], 'public_url_resource_record_unique');
            $table->unique('slug', 'public_url_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_url_slugs');
    }
};
