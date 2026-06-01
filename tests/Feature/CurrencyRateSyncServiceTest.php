<?php

namespace Tests\Feature;

use App\Contracts\CurrencyApiClientInterface;
use App\Contracts\CurrencyRepositoryInterface;
use App\DTO\ExchangeRateDTO;
use App\Services\CurrencyRateSyncService;
use Illuminate\Support\Collection;
use Psr\Log\LoggerInterface;
use Tests\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class CurrencyRateSyncServiceTest extends TestCase
{
    private CurrencyApiClientInterface&MockObject $apiClient;
    private CurrencyRepositoryInterface&MockObject $repository;
    private LoggerInterface&MockObject $logger;
    private CurrencyRateSyncService $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->apiClient = $this->createMock(CurrencyApiClientInterface::class);
        $this->repository = $this->createMock(CurrencyRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        
        $this->service = new CurrencyRateSyncService(
            $this->apiClient,
            $this->repository,
            $this->logger
        );
        
        config(['currency.base_currency' => 'USD']);
    }

    public function test_it_cancels_if_no_active_currencies(): void
    {
        $this->repository->expects($this->once())
            ->method('getActiveCurrencies')
            ->willReturn(new Collection([]));
            
        $this->logger->expects($this->once())
            ->method('info')
            ->with('Currency sync cancelled: no active currencies.');
            
        $this->apiClient->expects($this->never())->method('fetchLatestRates');
        
        $count = $this->service->sync();
        $this->assertEquals(0, $count);
    }

    public function test_it_syncs_rates_successfully(): void
    {
        $activeCurrencies = collect([
            ['code' => 'EUR', 'is_active' => true],
            ['code' => 'RUB', 'is_active' => true],
            ['code' => 'USD', 'is_active' => true], // Base currency
        ]);
        
        $this->repository->expects($this->once())
            ->method('getActiveCurrencies')
            ->willReturn($activeCurrencies);
            
        $dtos = [
            new ExchangeRateDTO('EUR', '0.85000000', new \DateTimeImmutable()),
            new ExchangeRateDTO('RUB', '90.00000000', new \DateTimeImmutable()),
        ];
        
        $this->apiClient->expects($this->once())
            ->method('fetchLatestRates')
            ->with('USD', ['EUR', 'RUB'])
            ->willReturn($dtos);
            
        $this->repository->expects($this->once())
            ->method('saveLatestRates')
            ->with($this->callback(function (array $ratesToSave) {
                return count($ratesToSave) === 3 &&
                    $ratesToSave[0]->currencyCode === 'EUR' &&
                    $ratesToSave[1]->currencyCode === 'RUB' &&
                    $ratesToSave[2]->currencyCode === 'USD' &&
                    $ratesToSave[2]->rate === '1.00000000';
            }));
            
        $this->logger->expects($this->once())
            ->method('info')
            ->with('Successful currency sync: 3 records updated.');
            
        $count = $this->service->sync();
        
        $this->assertEquals(3, $count);
    }
}
