<?php

namespace App\Services;

use Illuminate\Database\ConnectionInterface;

final class AccountingVoucherRegistry
{
    /** Infer the receipt/payment channel from a clearly named cash or bank account. */
    public static function accountPaymentMethod(array $account, ?string $fallback = null): string
    {
        $label = mb_strtolower(implode(' ', array_filter([
            (string) ($account['code'] ?? ''),
            (string) ($account['name_ar'] ?? ''),
            (string) ($account['name_en'] ?? ''),
        ])));
        if (preg_match('/شبك|مدى|بطاق|فيزا|ماستر|pos|network|card|visa|mastercard|mada/i', $label)) {
            return 'card';
        }
        if (preg_match('/بوابة|الكترون|إلكترون|gateway|electronic|online payment/i', $label)) {
            return 'electronic';
        }

        // A combined label such as "الصندوق والبنك" is treated as a bank
        // account, so existing vouchers do not remain without a channel.
        if (preg_match('/بنك|bank/i', $label)) {
            return 'bank_transfer';
        }
        if (preg_match('/صندوق|نقد|cash/i', $label)) {
            return 'cash';
        }

        return in_array($fallback, ['cash', 'bank_transfer', 'cheque', 'card', 'electronic', 'other'], true)
            ? $fallback
            : 'unspecified';
    }

    public static function amountInWords(float $amount): string
    {
        $amount = max(0, round($amount, 2));
        $riyal = (int) floor($amount);
        $halala = (int) round(($amount - $riyal) * 100);
        if ($halala === 100) {
            $riyal++;
            $halala = 0;
        }

        $text = self::arabicInteger($riyal).' ريال سعودي';
        if ($halala > 0) {
            $text .= ' و'.self::arabicInteger($halala).' هللة';
        }

        return $text.' فقط لا غير';
    }

    /** Build the canonical, detailed statement shared by the entry, voucher and ledger. */
    public static function invoiceSettlementDescription(
        array $invoice,
        string $voucherType,
        float $amount,
        string $paymentMethod,
        ?string $externalReference = null,
        string $locale = 'ar',
    ): string {
        $isReceipt = $voucherType === 'receipt';
        $isEnglish = $locale === 'en';
        $invoiceType = (string) ($invoice['invoice_type'] ?? '');
        $invoiceTypeLabel = $isEnglish
            ? ($invoiceType === 'sales' ? 'sales' : 'purchase')
            : ($invoiceType === 'sales' ? 'مبيعات' : 'مشتريات');
        $partyLabel = $isEnglish
            ? ($invoiceType === 'sales' ? 'customer' : 'supplier')
            : ($invoiceType === 'sales' ? 'العميل' : 'المورد');
        $action = $isEnglish ? ($isReceipt ? 'Collection of' : 'Payment for') : ($isReceipt ? 'تحصيل' : 'سداد');
        $paymentLabels = [
            'ar' => [
                'cash' => 'نقدًا', 'bank_transfer' => 'تحويلًا بنكيًا', 'cheque' => 'بشيك',
                'card' => 'عبر الشبكة / البطاقة', 'electronic' => 'إلكترونيًا',
                'other' => 'بطريقة أخرى', 'unspecified' => 'بطريقة غير محددة',
            ],
            'en' => [
                'cash' => 'in cash', 'bank_transfer' => 'by bank transfer', 'cheque' => 'by cheque',
                'card' => 'by card / network', 'electronic' => 'electronically',
                'other' => 'by another method', 'unspecified' => 'by an unspecified method',
            ],
        ];
        $method = $paymentLabels[$locale][$paymentMethod] ?? $paymentLabels[$locale]['unspecified'];
        $invoiceNumber = trim((string) ($invoice['invoice_number'] ?? '')) ?: ($isEnglish ? 'no number' : 'بدون رقم');
        $party = trim((string) ($invoice['counterparty_name'] ?? '')) ?: ($isEnglish
            ? ($isReceipt ? 'customer' : 'supplier')
            : ($isReceipt ? 'العميل' : 'المورد'));
        $currency = strtoupper((string) ($invoice['currency_code'] ?? 'SAR'));
        $invoiceTotal = number_format((float) ($invoice['grand_total'] ?? 0), 2, '.', '');
        $settlementAmount = number_format($amount, 2, '.', '');
        $description = $isEnglish
            ? $action.' '.$invoiceTypeLabel.' invoice '.$invoiceNumber.' for '.$partyLabel.' '.$party
                .'. Invoice total: '.$currency.' '.$invoiceTotal.'; amount '.($isReceipt ? 'collected' : 'paid')
                .' on this voucher: '.$currency.' '.$settlementAmount.'. Payment method: '.$method.'.'
            : $action.' فاتورة '.$invoiceTypeLabel.' رقم '.$invoiceNumber
                .' الخاصة بـ'.$partyLabel.' '.$party.'. إجمالي الفاتورة '.$invoiceTotal.' '.$currency
                .'، والمبلغ '.($isReceipt ? 'المحصّل' : 'المسدّد').' في هذا السند '
                .$settlementAmount.' '.$currency.'. تمت العملية '.$method.'.';
        if ($externalReference !== null && trim($externalReference) !== ''
            && trim($externalReference) !== $invoiceNumber) {
            $description .= $isEnglish
                ? ' Transaction reference: '.trim($externalReference).'.'
                : ' مرجع عملية التحصيل/السداد: '.trim($externalReference).'.';
        }

        return $description;
    }

    private static function arabicInteger(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }
        $ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];
        $teens = ['عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
        $tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
        $hundreds = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];
        $underThousand = static function (int $value) use ($ones, $teens, $tens, $hundreds): string {
            $parts = [];
            if ($value >= 100) {
                $parts[] = $hundreds[intdiv($value, 100)];
                $value %= 100;
            }
            if ($value >= 10 && $value <= 19) {
                $parts[] = $teens[$value - 10];
            } elseif ($value >= 20) {
                $unit = $value % 10;
                $parts[] = $unit ? $ones[$unit].' و'.$tens[intdiv($value, 10)] : $tens[intdiv($value, 10)];
            } elseif ($value > 0) {
                $parts[] = $ones[$value];
            }

            return implode(' و', $parts);
        };

        $groups = [];
        foreach ([[1000000, 'مليون', 'مليونان', 'ملايين'], [1000, 'ألف', 'ألفان', 'آلاف']] as [$divisor, $one, $two, $plural]) {
            $count = intdiv($number, $divisor);
            if ($count > 0) {
                $groups[] = match (true) {
                    $count === 1 => $one,
                    $count === 2 => $two,
                    $count <= 10 => $underThousand($count).' '.$plural,
                    default => $underThousand($count).' '.($divisor === 1000 ? 'ألفًا' : 'مليونًا'),
                };
                $number %= $divisor;
            }
        }
        if ($number > 0) {
            $groups[] = $underThousand($number);
        }

        return implode(' و', $groups);
    }

    /** Create the standalone voucher record linked to its journal entry. */
    public static function record(ConnectionInterface $connection, array $data): int
    {
        $entryId = (int) ($data['entry_id'] ?? 0);
        $type = (string) ($data['voucher_type'] ?? '');
        if ($entryId < 1 || ! in_array($type, ['receipt', 'payment'], true)) {
            throw new \InvalidArgumentException('Invalid accounting voucher data.');
        }

        $existing = $connection->table('accounting_vouchers')
            ->where('entry_id', $entryId)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }

        $sourceKind = (string) ($data['source_kind'] ?? 'manual');
        $description = trim((string) ($data['description'] ?? ''));
        $descriptionEn = trim((string) ($data['description_en'] ?? ''));
        if (in_array($sourceKind, ['settlement', 'booking'], true)) {
            $journal = $connection->table('accounting_entries')->select('description', 'description_en')
                ->where('id', $entryId)->first();
            $journalDescription = $journal->description ?? null;
            if (is_string($journalDescription) && trim($journalDescription) !== '') {
                $description = trim($journalDescription);
            }
            if (is_string($journal->description_en ?? null) && trim($journal->description_en) !== '') {
                $descriptionEn = trim($journal->description_en);
            }
        }

        $id = (int) $connection->table('accounting_vouchers')->insertGetId([
            'voucher_type' => $type,
            'voucher_date' => (string) $data['voucher_date'],
            'party_name' => trim((string) ($data['party_name'] ?? '')) ?: null,
            'description' => $description,
            'description_en' => $descriptionEn ?: null,
            'amount' => number_format((float) ($data['amount'] ?? 0), 2, '.', ''),
            'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'SAR')),
            'payment_method' => self::paymentMethodForAccount(
                $connection,
                ! empty($data['cash_account_id']) ? (int) $data['cash_account_id'] : null,
                (string) ($data['payment_method'] ?? 'unspecified'),
            ),
            'cash_account_id' => ! empty($data['cash_account_id']) ? (int) $data['cash_account_id'] : null,
            'invoice_id' => ! empty($data['invoice_id']) ? (int) $data['invoice_id'] : null,
            'entry_id' => $entryId,
            'external_reference' => trim((string) ($data['external_reference'] ?? '')) ?: null,
            'source_kind' => $sourceKind,
            'created_by' => trim((string) ($data['created_by'] ?? '')) ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $year = substr((string) $data['voucher_date'], 0, 4);
        $prefix = $type === 'receipt' ? 'RCV' : 'PAY';
        $connection->table('accounting_vouchers')->where('id', $id)->update([
            'reference_number' => $prefix.'-'.$year.'-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT),
        ]);

        return $id;
    }

    private static function paymentMethodForAccount(
        ConnectionInterface $connection,
        ?int $accountId,
        string $fallback,
    ): string {
        if (! $accountId) {
            return self::accountPaymentMethod([], $fallback);
        }

        $account = $connection->table('accounting_accounts')
            ->select('code', 'name_ar', 'name_en')
            ->where('id', $accountId)
            ->first();

        return self::accountPaymentMethod((array) ($account ?? []), $fallback);
    }
}
