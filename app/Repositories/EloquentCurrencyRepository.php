<?php

namespace App\Repositories;

use App\Contracts\CurrencyRepositoryInterface;
use App\DTO\ExchangeRateDTO;
use App\Models\Currency;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentCurrencyRepository implements CurrencyRepositoryInterface
{
    public function getActiveCurrencies(): Collection
    {
        return Currency::where('is_active', true)->get();
    }

    public function getLatestRate(string $code): ?string
    {
        return Currency::where('code', $code)->value('rate');
    }

    public function saveLatestRates(array $dtos): void
    {
        DB::transaction(function () use ($dtos) {
            foreach ($dtos as $dto) {
                /** @var ExchangeRateDTO $dto */
                Currency::where('code', $dto->currencyCode)->update([
                    'rate' => $dto->rate,
                    'fetched_at' => $dto->fetchedAt,
                ]);
            }
        });
    }

    public function getLatestRatesGrid(): Collection
    {
        return Currency::whereNotNull('rate')->get();
    }

    public function getAllCurrencies(): Collection
    {
        return Currency::all();
    }

    public function createCurrency(array $data): Currency
    {
        return Currency::create($data);
    }

    public function updateCurrency(Currency $currency, array $data): Currency
    {
        $currency->update($data);
        return $currency;
    }

    public function deleteCurrency(Currency $currency): void
    {
        $currency->delete();
    }
}
