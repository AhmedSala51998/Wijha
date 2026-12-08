<?php

namespace App\Console\Commands;

use App\Services\FixedAssetDepreciationScheduleService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

final class DepreciateFixedAssets extends Command
{
    protected $signature = 'accounting:depreciate-assets {--month= : Month to post in YYYY-MM format; defaults to last month}';
    protected $description = 'Post scheduled monthly depreciation for active fixed assets';

    public function handle(FixedAssetDepreciationScheduleService $service): int
    {
        $month = (string) ($this->option('month') ?: Carbon::now()->subMonth()->format('Y-m'));
        try {
            $posted = $service->postMonth($month);
        } catch (\InvalidArgumentException $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
        $this->info("Posted depreciation for {$posted} asset(s) for {$month}.");
        return self::SUCCESS;
    }
}
