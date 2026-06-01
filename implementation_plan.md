# Комплексный технический проект (Супер-План): Модуль конвертации и синхронизации валют в Laravel

Данный документ представляет собой архитектурно выверенную спецификацию производственного уровня для создания изолированного модуля хранения, синхронизации и конвертации валют на базе Laravel 11+ / PHP 8.3+.

Архитектура строго следует принципам **SOLID, DRY, KISS, YAGNI**, использует современные возможности PHP (строгая типизация, `readonly` свойства, Enums, DTO) и паттерн **Data Mapper / Repository** для полной изоляции бизнес-логики от механизмов персистенции.

---

## 1. Архитектурная концепция и слои приложения

Проект организован по принципам чистой архитектуры (Clean/Layered Architecture), разделяя систему на 4 изолированных слоя:

```

┌────────────────────────────────────────────────────────┐
│  Presentation Layer                                    │
│  (Admin Controllers, Blade Views, Requests, Middleware) │
├────────────────────────────────────────────────────────┤
│  Application Layer                                     │
│  (Sync Orchestrators, Console Commands)                │
├────────────────────────────────────────────────────────┤
│  Domain Layer                                          │
│  (Contracts/Interfaces, DTOs, Enums, Exceptions)       │
├────────────────────────────────────────────────────────┤
│  Infrastructure Layer                                  │
│  (Eloquent Repositories, HTTP API Clients, Models)     │
└────────────────────────────────────────────────────────┘

```

### Реализация ключевых принципов:
* **SOLID:** Инверсия зависимостей (**DIP**). Контроллеры, команды и сервисы зависят исключительно от интерфейсов (Contracts). Клиент API изолирован интерфейсом, что позволяет заменить FreeCurrencyAPI на любой другой источник без изменения бизнес-логики (**OCP**).
* **DRY:** Расчёт кросс-курсов и интеграционные HTTP-вызовы инкапсулированы в единичных классах-сервисах.
* **KISS & YAGNI:** Отказ от избыточных паттернов вроде CQRS или Event Sourcing. Простая сессионная авторизация для админки без разворачивания тяжеловесных UI-стартеров (Breeze/Jetstream), так как требуется только изолированная страница просмотра/управления.
* **Финансовая точность:** Полный запрет на использование типов данных `float`/`double` на всех этапах передачи и расчёта данных. В БД применяется `DECIMAL`, в PHP — расширение `BCMath`.

---

## 2. Унифицированная структура каталогов и файлов


```

app/
├── Console/
│   └── Commands/
│       └── SyncExchangeRatesCommand.php    # Artisan-команда (currency:sync)
├── Contracts/                             # Слой Domain (Абстракции)
│   ├── CurrencyApiClientInterface.php      # Контракт для работы с внешним API
│   ├── CurrencyConverterInterface.php      # Контракт для сервиса конвертации
│   └── CurrencyRepositoryInterface.php     # Контракт для управления персистенцией
├── DTO/                                   # Слой Domain (Транспорт данных)
│   └── ExchangeRateDTO.php                 # Иммутабельный объект курса валюты
├── Enums/                                 # Слой Domain (Справочники)
│   └── CurrencyCode.php                    # Backed Enum с ISO-4217 кодами
├── Exceptions/                            # Слой Domain (Исключения)
│   ├── CurrencyNotFoundException.php       # Запрашиваемая валюта отсутствует в системе
│   └── RateProviderException.php           # Сбой внешнего провайдера (HTTP 4xx/5xx/Timeout)
├── Http/                                  # Слой Presentation
│   ├── Controllers/
│   │   └── Admin/
│   │       ├── AuthController.php          # Сессионный вход/выход в админку
│   │       ├── CurrencyController.php      # CRUD управление списком доступных валют
│   │       └── ExchangeRateController.php  # Вывод сетки актуальных курсов
│   ├── Middleware/
│   │   └── SimpleAdminAuth.php             # Защита роутов админки
│   └── Requests/
│       ├── CurrencyStoreRequest.php        # Валидация добавления валюты
│       └── LoginRequest.php                # Валидация авторизации
├── Models/                                # Слой Infrastructure (Eloquent)
│   ├── Currency.php                        # Модель справочника валют
├── Providers/
│   └── CurrencyServiceProvider.php         # Регистрация и связывание (binding) интерфейсов
├── Repositories/                          # Слой Infrastructure (Реализация)
│   └── EloquentCurrencyRepository.php      # Реализация репозитория через Eloquent
└── Services/                              # Слой Application / Infrastructure
├── CurrencyConverter.php               # Ядро вычислений на базе BCMath
├── CurrencyRateSyncService.php         # Оркестратор синхронизации данных
└── FreeCurrencyApiClient.php           # Низкоуровневый HTTP-клиент (без сторонних SDK)

config/
├── currency.php                            # Настройки лимитов, API и точности BCMath
└── admin.php                               # Данные авторизации (хеш пароля) для демо-панели

database/
├── migrations/
│   ├── 2026_01_01_000001_create_currencies_table.php
│   └── 2026_01_01_000002_create_exchange_rates_table.php
└── seeders/
└── CurrencySeeder.php                  # Первичный сид дефолтных валют из Enum

resources/views/admin/
├── layouts/
│   └── app.blade.php                       # Общий шаблон админки (Tailwind via CDN/Стили)
├── login.blade.php                         # Экран авторизации
├── currencies/
│   ├── index.blade.php                     # Управление списком валют
│   ├── create.blade.php                    # Форма добавления
│   └── edit.blade.php                      # Форма редактирования
└── rates/
└── index.blade.php                     # Сетка курсов валют

routes/
├── web.php                                 # Маршруты панели управления
└── console.php                             # Регистрация ежедневного расписания (Scheduler)

docker/
├── php/
│   ├── Dockerfile                          # PHP 8.3-FPM + BCMath + Cron + Composer
│   └── php.ini                             # Производственные настройки лимитов
└── nginx/
└── default.conf                        # Конфигурация виртуального хоста Nginx

docker-compose.yml                          # Оркестрация локального окружения

```

---

## 3. Спецификация инфраструктуры (Docker окружение)

Для локального развертывания используется стек из 4 контейнеров. Контейнер `cron` использует тот же образ, что и `app`, гарантируя идентичность окружения и доступ к CLI Laravel.

### Конфигурация Docker Compose (`docker-compose.yml`)
* **app:** `php:8.3-fpm`, монтирование кода `./:/var/www/html`, внутренняя сеть.
* **nginx:** Порт `8080:80`, проксирование на `app:9000`.
* **mysql:** Образ `mysql:8.0`, постоянный volume `mysql_data`, порт `3306` наружу (при необходимости дебага).
* **cron:** Запуск демона расписания через `php artisan schedule:work` или классический `cron` внутри контейнера.

### Особенности PHP Dockerfile:
* Установка системных зависимостей (`libpng-dev`, `libzip-dev`, `unzip` и т.д.).
* Установка обязательных PHP-расширений: `bcmath`, `pdo_mysql`, `opcache`, `zip`.
* Multi-stage копирование бинарного файла Composer (`from=composer:latest /usr/bin/composer /usr/bin/composer`).

---

## 4. Слой данных (Database & Configuration)

Реализована схема с разделением на справочник валют (для динамического управления через админку) актуальных курсов.

### Конфигурация `config/currency.php`
```php
return [
    'api_key' => env('FREECURRENCY_API_KEY'),
    'base_url' => env('FREECURRENCY_API_BASE_URL', '[https://api.freecurrencyapi.com/v1](https://api.freecurrencyapi.com/v1)'), - вынести просто в конфиг, не надо хранить в энвах
    'timeout' => (int) env('FREECURRENCY_TIMEOUT', 10), - вынести просто в конфиг, не надо хранить в энвах
    'retry_times' => (int) env('FREECURRENCY_RETRY_TIMES', 3), - вынести просто в конфиг, не надо хранить в энвах
    'retry_delay_ms' => (int) env('FREECURRENCY_RETRY_DELAY', 500), - вынести просто в конфиг, не надо хранить в энвах
    'bcmath_scale' => (int) env('CURRENCY_BCMATH_SCALE', 8),      // Точность вычислений - вынести просто в конфиг, не надо хранить в энвах
];

```

### Миграция: Справочник `currencies`

Позволяет гибко активировать/деактивировать валюты. Синк запрашивает курсы только для тех записей, у которых `is_active = true`.

```php
Schema::create('currencies', function (Blueprint $table) {
    $table->id();
    $table->char('code', 3)->unique(); // ISO-4217 (например, USD, EUR)
    $table->string('name', 100);       // Понятное имя (например, US Dollar)
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});

```

### Миграция: Таблица курсов `exchange_rates`

```php
Schema::create('exchange_rates', function (Blueprint $table) {
    $table->id();
    $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
    $table->decimal('rate', 16, 8); // Курс относительно базовой валюты (USD)
    $table->timestamp('fetched_at'); // Точное время фиксации курса провайдером
    $table->timestamps();

    // Индекс для оптимизации выборки последнего актуального курса по каждой валюте
    $table->index(['currency_id', 'fetched_at']);
});

```

### Справочник кодов (Domain Enum)

`App\Enums\CurrencyCode` используется для строгой типизации фабричных значений и первичного заполнения БД через `CurrencySeeder`.

```php
enum CurrencyCode: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case RUB = 'RUB';
    case GBP = 'GBP';
    case CNY = 'CNY';
    case JPY = 'JPY';
    case KZT = 'KZT';
}

```

---

## 5. Слой предметной области и абстракций (Domain Layer)

### Контракты (Interfaces)

```php
namespace App\Contracts;

use App\DTO\ExchangeRateDTO;

interface CurrencyApiClientInterface
{
    /**
     * @param string $baseCurrency
     * @param array<string> $targetCurrencies
     * @return array<ExchangeRateDTO>
     * @throws \App\Exceptions\RateProviderException
     */
    public function fetchLatestRates(string $baseCurrency, array $targetCurrencies): array;
}

```

```php
namespace App\Contracts;

interface CurrencyConverterInterface
{
    /**
     * @param string $amount Числовое значение в виде строки для сохранения точности BCMath
     * @param string $from ISO код исходной валюты
     * @param string $to ISO код целевой валюты
     * @return string Результат вычислений (строка с заданной точностью)
     * @throws \App\Exceptions\CurrencyNotFoundException
     */
    public function convert(string $amount, string $from, string $to): string;
}

```

```php
namespace App\Contracts;

use Illuminate\Support\Collection;
use App\Models\Currency;
use App\Models\ExchangeRate;

interface CurrencyRepositoryInterface
{
    public function getActiveCurrencies(): Collection;
    public function findByCode(string $code): ?Currency;
    public function saveLatestRates(array $dtos): void;
    public function getLatestRatesGrid(): Collection;
    
    public function getAllCurrencies(): Collection;
    public function createCurrency(array $data): Currency;
    public function updateCurrency(Currency $currency, array $data): Currency;
    public function deleteCurrency(Currency $currency): void;
}

```

### Data Transfer Object (DTO)

```php
namespace App\DTO;

final readonly class ExchangeRateDTO
{
    public function __construct(
        public string $currencyCode,
        public string $rate,
        public \DateTimeImmutable $fetchedAt
    ) {}
}

```

---

## 6. Реализация инфраструктуры и бизнес-логики

### Низкоуровневый клиент (`FreeCurrencyApiClient`)

Реализуется через встроенный `Illuminate\Support\Facades\Http`. Запрещено использовать кастомные SDK вендора.

* **Безопасность:** Ключ передается строго в заголовках (`Http::withHeaders(['apikey' => ...])`).
* **Отказоустойчивость:** Применяется цепочка методов `.retry(times, delay)` для нивелирования кратковременных сбоев сети.
* **Валидация ответов:** Любые статусы отличные от 2xx, а также ошибки парсинга JSON перехватываются и оборачиваются в `RateProviderException`.

### Логика конвертации (`CurrencyConverter`)

Так как базовая валюта во FreeCurrencyAPI по умолчанию — **USD** (на бесплатном тарифе менять базовую валюту в запросе нельзя), вычисление кросс-курса между любыми произвольными валютами (например, из `EUR` в `RUB`) рассчитывается через промежуточную базовую валюту.

**Математическая формула кросс-конвертации:**


$$\text{Результат} = \text{Amount} \times \left( \frac{\text{Target Rate to USD}}{\text{Source Rate to USD}} \right)$$

*Реализация на BCMath:*

```php
public function convert(string $amount, string $from, string $to): string
{
    if ($from === $to) {
        return $amount;
    }

    $scale = config('currency.bcmath_scale', 8);

    // Курс USD к самому себе всегда равен 1
    $fromRate = ($from === 'USD') ? '1.00000000' : $this->repository->getLatestRate($from);
    $toRate = ($to === 'USD') ? '1.00000000' : $this->repository->getLatestRate($to);

    if (!$fromRate || !$toRate) {
        throw new CurrencyNotFoundException("Курсы для валютной пары {$from} -> {$to} не найдены.");
    }

    // Вычисление: (Amount * toRate) / fromRate
    $step1 = bcmul($amount, $toRate, $scale);
    return bcdiv($step1, $fromRate, $scale);
}

```

### Синхронизатор (`CurrencyRateSyncService`)

Класс верхнего уровня (Application layer).

1. Извлекает активные валюты из `CurrencyRepositoryInterface`.
2. Передает их коды в `CurrencyApiClientInterface`.
3. Полученный массив DTO отправляет в репозиторий внутри единой СУБД-транзакции (`DB::transaction`) через метод `saveLatestRates()`.
4. Логирует результаты операции или системные сбои.

---

## 7. Консольное управление и планировщик

### Artisan-команда (`SyncExchangeRatesCommand`)

Сигнатура команды: `currency:sync`. Вызывает метод `sync()` сервиса `CurrencyRateSyncService`. Обеспечивает вывод в консоль этапов выполнения (`$this->info()`, `$this->error()`).

### Расписание в `routes/console.php`

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('currency:sync')->dailyAt('01:00')->onOneServer();

```

---

## 8. Интерфейс администратора (Presentation Layer)

Админка закрыта кастомным облегчённым middleware `SimpleAdminAuth`, проверяющим флаг в сессии. Пароль хранится в виде `bcrypt` хеша.

### Маршрутизация (`routes/web.php`)

```php
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\ExchangeRateController;

Route::get('/admin/login', [AuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login']);
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

Route::middleware(SimpleAdminAuth::class)->prefix('admin')->as('admin.')->group(function () {
    Route::get('/rates', [ExchangeRateController::class, 'index'])->name('rates.index');
    Route::resource('currencies', CurrencyController::class)->except(['show']);
});

```

### Представления (Blade)

* `admin/rates/index.blade.php`: Выводит матрицу / таблицу последних курсов валют относительно USD с индикацией времени последнего обновления (`fetched_at`).
* `admin/currencies/index.blade.php`: Таблица управления валютами с кнопками "Редактировать", "Удалить" и переключателем статуса `is_active`.

---

## 9. План автоматизированного тестирования

Покрытие делится на строгие изолированные Unit-тесты и комплексные Feature-тесты.

### Unit-тесты

* **`CurrencyConverterTest`:** Проверка точных расчётов без float-погрешностей. Тестирование сценариев: `USD -> EUR`, `EUR -> RUB`, `EUR -> EUR` (идентичность). Тестирование генерации исключения `CurrencyNotFoundException` при передаче неизвестного кода. Репозиторий подменяется через Mock.
* **`ExchangeRateDTOTest`:** Верификация иммутабельности DTO и строгости типов данных PHP 8.3.

### Feature-тесты

* **`FreeCurrencyApiClientTest`:** Тестирование интеграционного слоя. Использование `Http::fake()` для эмуляции ответов API.
* Сценарий 1: Успешный JSON-ответ -> парсинг в массив DTO.
* Сценарий 2: Ответ со статусом 401/429/500 -> генерация `RateProviderException`.
* Сценарий 3: Превышение таймаута ожидания -> проверка работы механизма автоматического повтора запроса (`retry`).


* **`SyncExchangeRatesCommandTest`:** Запуск команды через `this->artisan('currency:sync')`. Проверка физического появления записей в тестовой базе данных SQLite/MySQL.
* **`AdminCurrencyControllerTest`:** Проверка авторизации. Тестирование валидации форм (запрет дубликатов ISO-кодов, валидация длины строки) при CRUD операциях над валютами.

---

## 10. План верификации и запуска (Шаги разработчика)

1. **Развертывание окружения:**
```bash
docker compose up -d --build

```


2. **Установка зависимостей и настройка:**
```bash
docker compose exec app composer install
docker compose exec app cp .env.example .env
docker compose exec app php artisan key:generate

```


*Необходимо вручную прописать валидный `FREECURRENCY_API_KEY` в сформированный файл `.env`.*
3. **Инициализация БД:**
```bash
docker compose exec app php artisan migrate --seed

```


4. **Ручной запуск синхронизации:**
```bash
docker compose exec app php artisan currency:sync

```


5. **Запуск тестовой панели:**
```bash
docker compose exec app php artisan test

```


6. **Проверка работы в браузере:**
   Перейти на `http://localhost:8080/admin/rates` для контроля загруженной сетки курсов.
   """
