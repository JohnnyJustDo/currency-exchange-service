<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\CurrencyRepositoryInterface;
use App\Http\Controllers\Controller;

class ExchangeRateController extends Controller
{
    public function __construct(
        private readonly CurrencyRepositoryInterface $repository
    ) {}

    public function index()
    {
        $rates = $this->repository->getLatestRatesGrid();
        return view('admin.rates.index', compact('rates'));
    }
}
