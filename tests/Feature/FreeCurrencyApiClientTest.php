<?php

namespace Tests\Feature;

use App\Exceptions\RateProviderException;
use App\Services\FreeCurrencyApiClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FreeCurrencyApiClientTest extends TestCase
{
    private FreeCurrencyApiClient $apiClient;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->apiClient = new FreeCurrencyApiClient();
        
        config([
            'currency.api_key' => 'test-key',
            'currency.base_url' => 'https://api.freecurrencyapi.com/v1',
            'currency.timeout' => 1,
            'currency.retry_times' => 1,
            'currency.retry_delay_ms' => 10,
        ]);
    }

    public function test_it_throws_exception_if_api_key_is_missing(): void
    {
        config(['currency.api_key' => null]);
        
        $this->expectException(RateProviderException::class);
        $this->expectExceptionMessage('API key for FreeCurrencyAPI is not set.');
        
        $this->apiClient->fetchLatestRates('USD', ['EUR']);
    }

    public function test_it_returns_empty_array_if_target_currencies_empty(): void
    {
        $result = $this->apiClient->fetchLatestRates('USD', []);
        
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_it_fetches_and_returns_dtos(): void
    {
        Http::fake([
            'https://api.freecurrencyapi.com/v1/latest*' => Http::response([
                'data' => [
                    'EUR' => 0.85,
                    'RUB' => 90.5
                ]
            ], 200)
        ]);

        $dtos = $this->apiClient->fetchLatestRates('USD', ['EUR', 'RUB']);
        
        $this->assertCount(2, $dtos);
        
        $this->assertEquals('EUR', $dtos[0]->currencyCode);
        $this->assertEquals('0.85000000', $dtos[0]->rate); // formatted to 8 decimals
        
        $this->assertEquals('RUB', $dtos[1]->currencyCode);
        $this->assertEquals('90.50000000', $dtos[1]->rate);
    }

    public function test_it_throws_exception_on_http_error(): void
    {
        Http::fake([
            'https://api.freecurrencyapi.com/v1/latest*' => Http::response(['message' => 'Unauthorized'], 401)
        ]);

        $this->expectException(RateProviderException::class);
        
        $this->apiClient->fetchLatestRates('USD', ['EUR']);
    }
    
    public function test_it_throws_exception_on_invalid_response_format(): void
    {
        Http::fake([
            'https://api.freecurrencyapi.com/v1/latest*' => Http::response([
                'invalid_key' => 'value' // missing 'data'
            ], 200)
        ]);

        $this->expectException(RateProviderException::class);
        $this->expectExceptionMessageMatches('/Wrong response format/');
        
        $this->apiClient->fetchLatestRates('USD', ['EUR']);
    }
}
