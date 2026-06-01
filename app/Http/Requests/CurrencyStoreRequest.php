<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CurrencyStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return session()->has('admin_authenticated');
    }

    public function rules(): array
    {
        $currencyId = $this->route('currency') ? $this->route('currency')->id : null;

        return [
            'code' => 'required|string|size:3|unique:currencies,code,' . $currencyId,
            'name' => 'required|string|max:100',
            'is_active' => 'boolean',
        ];
    }
}
