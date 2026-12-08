<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

#[Scoped]
final class FixedAssetDepreciationScheduleService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminAccountingControlsService $controls,
        private readonly AdminAccountingService $accounting,
    ) {}

    /** Post every due monthly depreciation once. Returns the number of posted assets. */
    public function postMonth(string $month): int
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $month)
            || ! checkdate((int) substr($month, 5, 2), 1, (int) substr($month, 0, 4))) {
            throw new \InvalidArgumentException('Month must use YYYY-MM format.');
        }
        $monthStart = $month.'-01';
        $date = Carbon::parse($monthStart)->endOfMonth()->toDateString();
        $assets = $this->connection->table('accounting_fixed_assets')
            ->where('active', 1)
            ->whereNull('disposed_at')
            ->orderBy('id')
            ->get();
        $posted = 0;
        foreach ($assets as $asset) {
            $this->connection->beginTransaction();
            try {
                $asset = $this->connection->table('accounting_fixed_assets')
                    ->where('id', $asset->id)->where('active', 1)->whereNull('disposed_at')
                    ->lockForUpdate()->first();
                if (! $asset) {
                    $this->connection->commit();
                    continue;
                }
                $start = (string) ($asset->depreciation_start_date ?: ($asset->in_service_date ?: $asset->acquisition_date));
                if ($start > $date) {
                    $this->connection->commit();
                    continue;
                }
                $exists = $this->connection->table('accounting_asset_depreciations')
                    ->where('asset_id', $asset->id)
                    ->whereBetween('depreciation_month', [$monthStart, $date])
                    ->exists();
                if ($exists) {
                    $this->connection->commit();
                    continue;
                }
                // A closed period should be corrected by accounting before the scheduled post.
                $this->controls->accountingAssertOpenDate($date);
                $already = (float) $this->connection->table('accounting_asset_depreciations')
                    ->where('asset_id', $asset->id)->sum('amount');
                $book = max(0.0, (float) $asset->cost - $already);
                $floor = (float) $asset->residual_value;
                $remaining = max(0.0, $book - $floor);
                if ($remaining < 0.01) {
                    $this->connection->commit();
                    continue;
                }
                $method = (string) ($asset->depreciation_method ?: 'straight_line');
                if ($method === 'declining_balance') {
                    $rate = (float) ($asset->declining_rate ?: 20);
                    $amount = round($book * ($rate / 100) / 12, 2);
                } else {
                    // Existing registered assets and new straight-line assets use equal monthly charges.
                    $life = max(1, (int) $asset->useful_life_months);
                    $alreadyMonths = (int) $this->connection->table('accounting_asset_depreciations')
                        ->where('asset_id', $asset->id)->count();
                    $amount = round(((float) $asset->cost - $floor) / max(1, $life - $alreadyMonths), 2);
                }
                $amount = round(min($remaining, max(0.0, $amount)), 2);
                if ($amount < 0.01) {
                    $this->connection->commit();
                    continue;
                }
                $entry = (int) $this->connection->table('accounting_entries')->insertGetId([
                    'entry_date' => $date,
                    'description' => 'إهلاك مجدول · '.$asset->asset_name,
                    'source_type' => 'asset_depreciation',
                    'source_id' => 'asset-'.$asset->id.'-'.$month,
                    'created_by' => $this->accounting->accountingActor(),
                ]);
                $value = number_format($amount, 2, '.', '');
                $this->connection->table('accounting_lines')->insert([
                    ['entry_id' => $entry, 'account_id' => $asset->depreciation_expense_account_id, 'debit' => $value, 'credit' => '0.00', 'line_description' => 'مصروف الإهلاك المجدول'],
                    ['entry_id' => $entry, 'account_id' => $asset->accumulated_depreciation_account_id, 'debit' => '0.00', 'credit' => $value, 'line_description' => 'مجمع الإهلاك'],
                ]);
                $this->connection->table('accounting_asset_depreciations')->insert([
                    'asset_id' => $asset->id, 'depreciation_month' => $monthStart, 'amount' => $value,
                    'entry_id' => $entry, 'created_by' => $this->accounting->accountingActor(),
                ]);
                $this->connection->commit();
                $posted++;
            } catch (\Throwable $error) {
                if ($this->connection->transactionLevel()) {
                    $this->connection->rollBack();
                }
                Log::error('Scheduled fixed-asset depreciation failed', [
                    'asset_id' => $asset->id ?? null, 'month' => $month, 'exception' => $error,
                ]);
            }
        }
        return $posted;
    }
}
