<?php

namespace App\Console\Commands;

use App\Services\InstallmentPaymentService;
use Illuminate\Console\Command;

final class CaptureInstallmentBooking extends Command
{
    protected $signature = 'installments:capture-fulfilled {reference : Booking reference}';

    protected $description = 'Capture an authorised Tabby or Tamara order after the travel service is fulfilled';

    public function handle(InstallmentPaymentService $payments): int
    {
        try {
            $result = $payments->captureAfterFulfillment((string) $this->argument('reference'));
            $this->info(sprintf('Captured %s booking %s.', ucfirst($result['provider']), $result['reference']));
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
