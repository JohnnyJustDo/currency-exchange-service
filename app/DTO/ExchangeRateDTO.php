<?php

namespace App\DTO;

final readonly class ExchangeRateDTO
{
    public function __construct(
        public string $currencyCode,
        public string $rate,
        public \DateTimeImmutable $fetchedAt
    ) {}
}
