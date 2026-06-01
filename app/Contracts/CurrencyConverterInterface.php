<?php

namespace App\Contracts;

interface CurrencyConverterInterface
{
    /**
     * @param string $amount Value in string format to preserve precision for BCMath
     * @param string $from ISO code of the source currency
     * @param string $to ISO code of the target currency
     * @return string Calculation result with specified precision
     * @throws \App\Exceptions\CurrencyNotFoundException
     */
    public function convert(string $amount, string $from, string $to): string;
}
