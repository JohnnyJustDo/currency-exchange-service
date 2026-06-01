<?php

namespace Tests\Unit;

use App\Contracts\CurrencyRepositoryInterface;
use App\Exceptions\CurrencyNotFoundException;
use App\Services\CurrencyConverter;
use Tests\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class CurrencyConverterTest extends TestCase
{
    private CurrencyRepositoryInterface&MockObject $repository;
    private CurrencyConverter $converter;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->repository = $this->createMock(CurrencyRepositoryInterface::class);
        $this->converter = new CurrencyConverter($this->repository);
        
        config(['currency.bcmath_scale' => 8]);
    }

    public function test_it_returns_same_amount_if_currencies_are_equal(): void
    {
        $amount = '100.50';
        $result = $this->converter->convert($amount, 'EUR', 'EUR');
        
        $this->assertSame($amount, $result);
    }

    public function test_it_converts_usd_to_eur_correctly(): void
    {
        // rate EUR = 0.85
        $this->repository->expects($this->once())
            ->method('getLatestRate')
            ->with('EUR')
            ->willReturn('0.85000000');
            
        // (100 * 0.85) / 1 = 85
        $result = $this->converter->convert('100.00000000', 'USD', 'EUR');
        
        $this->assertSame('85.00000000', $result);
    }

    public function test_it_converts_eur_to_usd_correctly(): void
    {
        // rate EUR = 0.85
        $this->repository->expects($this->once())
            ->method('getLatestRate')
            ->with('EUR')
            ->willReturn('0.85000000');
            
        // (85 * 1) / 0.85 = 100
        $result = $this->converter->convert('85.00000000', 'EUR', 'USD');
        
        $this->assertSame('100.00000000', $result);
    }

    public function test_it_converts_cross_rates_correctly(): void
    {
        $this->repository->expects($this->exactly(2))
            ->method('getLatestRate')
            ->willReturnMap([
                ['EUR', '0.85000000'],
                ['RUB', '90.00000000'],
            ]);
            
        // 10 EUR -> RUB
        // (10 * 90) / 0.85 = 900 / 0.85 = 1058.82352941
        $result = $this->converter->convert('10', 'EUR', 'RUB');
        
        $this->assertSame('1058.82352941', $result);
    }

    public function test_it_throws_exception_if_currency_rate_not_found(): void
    {
        $this->repository->expects($this->exactly(1))
            ->method('getLatestRate')
            ->with('EUR')
            ->willReturn(null);
            
        $this->expectException(CurrencyNotFoundException::class);
        $this->expectExceptionMessage('Currency pair USD -> EUR not found.');
        
        $this->converter->convert('100', 'USD', 'EUR');
    }
}
