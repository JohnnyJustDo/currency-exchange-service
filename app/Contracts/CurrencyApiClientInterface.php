<?php

namespace App\Contracts;

use App\DTO\ExchangeRateDTO;

interface CurrencyApiClientInterface
{
    /**
     * @param string $baseCurrency
     * @param array<string> $targetCurrencies
     * @return array<ExchangeRateDTO>
     * @throws \App\Exceptions\RateProviderException
     */
    public function fetchLatestRates(string $baseCurrency, array $targetCurrencies): array;
}
