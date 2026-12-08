<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return Schema::hasTable('offers') && ! Schema::hasColumn('offers', 'public_slug');
    }

    public function up(): void
    {
        if (! Schema::hasColumn('offers', 'public_slug')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->char('public_slug', 40)->nullable()->unique('uq_offers_public_slug');
            });
        }
        foreach (DB::table('offers')->whereNull('public_slug')->pluck('id') as $id) {
            DB::table('offers')->where('id', $id)->whereNull('public_slug')
                ->update(['public_slug' => bin2hex(random_bytes(20))]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('offers', 'public_slug')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->dropUnique('uq_offers_public_slug');
                $table->dropColumn('public_slug');
            });
        }
    }
};
