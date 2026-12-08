<?php

namespace App\Repositories;

use App\Models\AccountingAccount;

final class AccountingAccountRepository
{
    public function __construct(private readonly AccountingAccount $accounts) {}

    public function ordered(bool $activeOnly = true): array
    {
        return $this->accounts->newQuery()->toBase()
            ->when($activeOnly, fn ($query) => $query->where('active', 1))
            ->orderBy('code')
            ->get()->map(static fn (object $row): array => (array) $row)->all();
    }

    public function postable(?string $type = null): array
    {
        $q = $this->accounts->newQuery()->toBase()->from('accounting_accounts as a')
            ->join('accounting_account_hierarchy as h',
                'h.account_id', '=', 'a.id')
            ->select('a.*')
            ->where('a.active', 1)
            ->where('h.is_group', 0)
            ->when($type !== null, fn ($query) => $query->where('a.account_type', $type))
            ->orderBy('a.code')
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        return $q->all();
    }
}
