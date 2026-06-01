@extends('admin.layouts.app')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Редактирование валюты: {{ $currency->code }}</h1>
    </div>

    <div class="bg-white shadow overflow-hidden sm:rounded-lg p-6 max-w-2xl">
        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.currencies.update', $currency) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="mb-4">
                <label for="code" class="block text-sm font-medium text-gray-700">Код (ISO-4217, 3 буквы)</label>
                <input type="text" name="code" id="code" value="{{ old('code', $currency->code) }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm border p-2" required maxlength="3">
            </div>

            <div class="mb-4">
                <label for="name" class="block text-sm font-medium text-gray-700">Название</label>
                <input type="text" name="name" id="name" value="{{ old('name', $currency->name) }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm border p-2" required>
            </div>

            <div class="mb-4 flex items-center">
                <input id="is_active" name="is_active" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded" {{ old('is_active', $currency->is_active) ? 'checked' : '' }}>
                <label for="is_active" class="ml-2 block text-sm text-gray-900">Активна (участвует в синхронизации)</label>
            </div>

            <div class="mt-6 flex items-center justify-end">
                <a href="{{ route('admin.currencies.index') }}" class="text-gray-600 hover:text-gray-900 mr-4">Отмена</a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Сохранить изменения
                </button>
            </div>
        </form>
    </div>
@endsection
