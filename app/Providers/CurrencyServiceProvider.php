<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class CurrencyServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Contracts\CurrencyApiClientInterface::class,
            \App\Services\FreeCurrencyApiClient::class
        );

        $this->app->bind(
            \App\Contracts\CurrencyConverterInterface::class,
            \App\Services\CurrencyConverter::class
        );

        $this->app->bind(
            \App\Contracts\CurrencyRepositoryInterface::class,
            \App\Repositories\EloquentCurrencyRepository::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
