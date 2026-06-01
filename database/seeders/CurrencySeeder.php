<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $currencies = [
            ['code' => 'USD', 'name' => 'US Dollar'],
            ['code' => 'EUR', 'name' => 'Euro'],
            ['code' => 'RUB', 'name' => 'Russian Ruble'],
            ['code' => 'GBP', 'name' => 'British Pound'],
            ['code' => 'CNY', 'name' => 'Chinese Yuan'],
            ['code' => 'JPY', 'name' => 'Japanese Yen'],
        ];

        foreach ($currencies as $currency) {
            \App\Models\Currency::updateOrCreate(
                ['code' => $currency['code']],
                ['name' => $currency['name'], 'is_active' => true]
            );
        }
    }
}
