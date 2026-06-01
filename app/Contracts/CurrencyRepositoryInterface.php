<?php

namespace App\Contracts;

use Illuminate\Support\Collection;
use App\Models\Currency;

interface CurrencyRepositoryInterface
{
    public function getActiveCurrencies(): Collection;
    public function getLatestRate(string $code): ?string;
    public function saveLatestRates(array $dtos): void;
    public function getLatestRatesGrid(): Collection;
    
    public function getAllCurrencies(): Collection;
    public function createCurrency(array $data): Currency;
    public function updateCurrency(Currency $currency, array $data): Currency;
    public function deleteCurrency(Currency $currency): void;
}
