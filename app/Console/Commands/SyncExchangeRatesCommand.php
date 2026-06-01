<?php

namespace App\Console\Commands;

use App\Services\CurrencyRateSyncService;
use Illuminate\Console\Command;

class SyncExchangeRatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'currency:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync currency exchange rates from FreeCurrencyAPI';

    /**
     * Execute the console command.
     */
    public function handle(CurrencyRateSyncService $syncService): int
    {
        $this->info('Starting currency rates sync...');

        try {
            $count = $syncService->sync();
            $this->info("Successfully synced rates for {$count} currencies.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Failed to sync currency rates: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
