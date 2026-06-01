<?php

namespace App\Services;

use App\Contracts\CurrencyApiClientInterface;
use App\Contracts\CurrencyRepositoryInterface;
use App\DTO\ExchangeRateDTO;
use Psr\Log\LoggerInterface;

class CurrencyRateSyncService
{
    public function __construct(
        private readonly CurrencyApiClientInterface $apiClient,
        private readonly CurrencyRepositoryInterface $repository,
        private readonly LoggerInterface $logger
    ) {
    }

    public function sync(): int
    {
        try {
            $activeCurrencies = $this->repository->getActiveCurrencies();

            if ($activeCurrencies->isEmpty()) {
                $this->logger->info('Currency sync cancelled: no active currencies.');
                return 0;
            }

            $baseCurrency = config('currency.base_currency', 'USD');
            $currencyCodes = $activeCurrencies->pluck('code')
                ->filter(fn (string $code) => $code !== $baseCurrency)
                ->values()
                ->toArray();

            $dtos = [];
            if (!empty($currencyCodes)) {
                $dtos = $this->apiClient->fetchLatestRates($baseCurrency, $currencyCodes);
            }

            // Always add the base currency with a rate of 1.0
            if ($activeCurrencies->contains('code', $baseCurrency)) {
                $dtos[] = new ExchangeRateDTO($baseCurrency, '1.00000000', new \DateTimeImmutable());
            }

            if (empty($dtos)) {
                $this->logger->warning('Currency sync returned an empty array from the API and no base currency was found.');
                return 0;
            }

            $this->repository->saveLatestRates($dtos);

            $this->logger->info(sprintf('Successful currency sync: %d records updated.', count($dtos)));
            return count($dtos);

        } catch (\Throwable $e) {
            $this->logger->error('Error during currency sync: ' . $e->getMessage(), [
                'exception' => $e
            ]);
            throw $e;
        }
    }
}
