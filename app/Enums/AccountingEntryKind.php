<?php

namespace App\Enums;

enum AccountingEntryKind
{
    case Expense;
    case Journal;
    case Payment;
    case Receipt;

    public function view(): string
    {
        return match ($this) {
            self::Expense, self::Payment => 'payment',
            self::Journal => 'journal',
            self::Receipt => 'receipt',
        };
    }

    public function source(): string
    {
        return match ($this) {
            self::Expense => 'expense',
            self::Journal => 'manual',
            self::Payment => 'payment',
            self::Receipt => 'receipt',
        };
    }
}
