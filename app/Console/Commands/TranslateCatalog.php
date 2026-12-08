<?php

namespace App\Console\Commands;

use App\Services\CatalogTranslations;
use Illuminate\Console\Command;

final class TranslateCatalog extends Command
{
    protected $signature = 'wijha:translate-catalog';
    protected $description = 'Fill missing English catalog fields, preserving existing translations';

    public function handle(CatalogTranslations $translations): int
    {
        $missing = $translations->fill(true);
        $this->info("Catalog processed. Fields still awaiting English translation: {$missing}.");

        return $missing ? self::FAILURE : self::SUCCESS;
    }
}
