<?php

namespace App\Services;

use App\Contracts\CurrencyConverterInterface;
use App\Contracts\CurrencyRepositoryInterface;
use App\Exceptions\CurrencyNotFoundException;

class CurrencyConverter implements CurrencyConverterInterface
{
    public function __construct(
        private readonly CurrencyRepositoryInterface $repository
    ) {
    }

    public function convert(string $amount, string $from, string $to): string
    {
        if ($from === $to) {
            return $amount;
        }

        $scale = config('currency.bcmath_scale', 8);

        $fromRate = ($from === 'USD') ? '1.00000000' : $this->repository->getLatestRate($from);
        $toRate = ($to === 'USD') ? '1.00000000' : $this->repository->getLatestRate($to);

        if (!$fromRate || !$toRate) {
            throw new CurrencyNotFoundException("Currency pair {$from} -> {$to} not found.");
        }

        $step1 = bcmul($amount, $toRate, $scale);
        return bcdiv($step1, $fromRate, $scale);
    }
}
