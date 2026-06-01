<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\CurrencyRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\CurrencyStoreRequest;
use App\Models\Currency;

class CurrencyController extends Controller
{
    public function __construct(
        private readonly CurrencyRepositoryInterface $repository
    ) {}

    public function index()
    {
        $currencies = $this->repository->getAllCurrencies();
        return view('admin.currencies.index', compact('currencies'));
    }

    public function create()
    {
        return view('admin.currencies.create');
    }

    public function store(CurrencyStoreRequest $request)
    {
        $data = $request->validated();
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->has('is_active');

        $this->repository->createCurrency($data);

        return redirect()->route('admin.currencies.index')->with('success', 'Валюта добавлена');
    }

    public function edit(Currency $currency)
    {
        return view('admin.currencies.edit', compact('currency'));
    }

    public function update(CurrencyStoreRequest $request, Currency $currency)
    {
        $data = $request->validated();
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->has('is_active');

        $this->repository->updateCurrency($currency, $data);

        return redirect()->route('admin.currencies.index')->with('success', 'Валюта обновлена');
    }

    public function destroy(Currency $currency)
    {
        $this->repository->deleteCurrency($currency);
        return redirect()->route('admin.currencies.index')->with('success', 'Валюта удалена');
    }
}
