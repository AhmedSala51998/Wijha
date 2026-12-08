<?php

namespace App\Services;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AccountingAttachmentService
{
    /** Save optional files to the private local disk and link them to related accounting records. */
    public function storeFromRequest(
        ConnectionInterface $connection,
        Request $request,
        array $links,
    ): void {
        $files = $request->file('attachments', []);
        if (! is_array($files) || $files === []) {
            return;
        }

        $english = app()->getLocale() === 'en';
        $request->validate([
            'attachments' => ['sometimes', 'array', 'max:10'],
            'attachments.*' => [
                'file', 'max:10240',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,csv,txt',
            ],
        ], [
            'attachments.max' => $english ? 'You can attach up to 10 files.' : 'يمكن إرفاق 10 ملفات كحد أقصى.',
            'attachments.*.max' => $english ? 'Each file must be 10 MB or smaller.' : 'يجب ألا يتجاوز حجم كل ملف 10 ميجابايت.',
            'attachments.*.mimes' => $english
                ? 'Unsupported file type. Use PDF, image, Office, CSV, or TXT files.'
                : 'نوع الملف غير مدعوم. استخدم PDF أو صورة أو مستند Office أو CSV أو TXT.',
        ]);

        $links = array_filter([
            'entry_id' => isset($links['entry_id']) && (int) $links['entry_id'] > 0 ? (int) $links['entry_id'] : null,
            'voucher_id' => isset($links['voucher_id']) && (int) $links['voucher_id'] > 0 ? (int) $links['voucher_id'] : null,
            'invoice_id' => isset($links['invoice_id']) && (int) $links['invoice_id'] > 0 ? (int) $links['invoice_id'] : null,
        ], static fn ($value): bool => $value !== null);
        if ($links === []) {
            throw new \LogicException('An accounting attachment must be linked to a document.');
        }

        $storedPaths = [];
        try {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    throw ValidationException::withMessages(['attachments' => app()->getLocale() === 'en'
                        ? 'One of the selected files could not be read.'
                        : 'تعذر قراءة أحد الملفات المرفقة.']);
                }
                $path = $file->store('accounting/attachments/'.date('Y/m'), 'local');
                if (! $path) {
                    throw new \RuntimeException('Could not store accounting attachment.');
                }
                $storedPaths[] = $path;
                $connection->table('accounting_attachments')->insert([
                    'public_id' => (string) Str::uuid(),
                    ...$links,
                    'stored_path' => $path,
                    'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                    'mime_type' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
                    'size_bytes' => (int) $file->getSize(),
                    'uploaded_by' => (string) (auth()->user()?->name ?? 'admin'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function forDocuments(ConnectionInterface $connection, array $links): array
    {
        $links = array_filter([
            'entry_id' => (int) ($links['entry_id'] ?? 0),
            'voucher_id' => (int) ($links['voucher_id'] ?? 0),
            'invoice_id' => (int) ($links['invoice_id'] ?? 0),
        ]);
        if ($links === []) {
            return [];
        }
        $query = $connection->table('accounting_attachments')
            ->select('public_id', 'original_name', 'mime_type', 'size_bytes', 'created_at')
            ->where(function ($query) use ($links): void {
                $first = true;
                foreach ($links as $column => $id) {
                    $method = $first ? 'where' : 'orWhere';
                    $query->{$method}($column, $id);
                    $first = false;
                }
            })
            ->orderByDesc('id')
            ->get();

        return $query->map(static fn (object $row): array => (array) $row)->all();
    }

    public function download(ConnectionInterface $connection, string $publicId)
    {
        $attachment = $connection->table('accounting_attachments')
            ->where('public_id', $publicId)
            ->first();
        abort_unless($attachment && Storage::disk('local')->exists($attachment->stored_path), 404);

        return Storage::disk('local')->download(
            $attachment->stored_path,
            $attachment->original_name,
            ['Content-Type' => $attachment->mime_type ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff'],
        );
    }
}
