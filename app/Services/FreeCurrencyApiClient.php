<?php

namespace App\Services;

use App\Contracts\CurrencyApiClientInterface;
use App\DTO\ExchangeRateDTO;
use App\Exceptions\RateProviderException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FreeCurrencyApiClient implements CurrencyApiClientInterface
{
    public function fetchLatestRates(string $baseCurrency, array $targetCurrencies): array
    {
        $apiKey = config('currency.api_key');
        $baseUrl = config('currency.base_url');
        $timeout = config('currency.timeout');
        $retryTimes = config('currency.retry_times');
        $retryDelay = config('currency.retry_delay_ms');

        if (empty($apiKey)) {
            throw new RateProviderException('API key for FreeCurrencyAPI is not set.');
        }

        if (empty($targetCurrencies)) {
            return [];
        }

        try {
            $response = Http::withHeaders(['apikey' => $apiKey])
                ->timeout($timeout)
                ->retry($retryTimes, $retryDelay)
                ->get("{$baseUrl}/latest", [
                    'base_currency' => $baseCurrency,
                    'currencies' => implode(',', $targetCurrencies),
                ]);

            if ($response->failed()) {
                Log::error('FreeCurrencyAPI HTTP Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new RateProviderException("HTTP error: " . $response->status());
            }

            $data = $response->json('data');

            if (!is_array($data)) {
                throw new RateProviderException('Wrong response format from API (data missing or invalid).');
            }

            $result = [];
            $fetchedAt = new \DateTimeImmutable();

            foreach ($data as $currencyCode => $rate) {
                $rateStr = is_float($rate) ? sprintf('%.8f', $rate) : (string) $rate;
                $result[] = new ExchangeRateDTO($currencyCode, $rateStr, $fetchedAt);
            }

            return $result;

        } catch (\Throwable $e) {
            throw new RateProviderException('Error during request to FreeCurrencyAPI: ' . $e->getMessage(), 0, $e);
        }
    }
}
