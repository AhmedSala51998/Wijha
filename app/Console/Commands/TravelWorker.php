<?php

namespace App\Console\Commands;

use App\Services\PortalInitializerService;
use App\Services\TravelWorkerService;
use Illuminate\Console\Command;
use Illuminate\Http\Exceptions\HttpResponseException;

final class TravelWorker extends Command
{
    protected $signature = 'travel:work';

    protected $description = 'Expire booking holds, retry late-payment refunds, evaluate price alerts and process travel reminders';

    public function handle(
        PortalInitializerService $startup,
        TravelWorkerService $worker,
    ): int {
        try {
            $startup->initialize(false);
            $worker->process();
        } catch (HttpResponseException $exception) {
            return $exception->getResponse()->getStatusCode() >= 400 ? self::FAILURE : self::SUCCESS;
        }

        return self::SUCCESS;
    }
}
