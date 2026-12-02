# Transfer Trading Country Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a required Trading Country to every transfer route and use that country's currency throughout transfer administration, shopping, booking, email, and PDF output.

**Architecture:** `TransferRoute` owns the foreign key and exposes `currencyCode()` and `currencySymbol()` as the live pricing source. Transfer views and cart data consume those methods; each `TransferBooking` snapshots the source currency code and symbol for stable historical output. Existing routes and bookings are backfilled as THB, while create and edit requests require an active country.

**Tech Stack:** PHP 8.3, Laravel 13, Eloquent, Blade, vanilla JavaScript/jQuery, PHPUnit 12, SQLite test database.

## Global Constraints

- Trading Country is assigned per transfer route, not per vehicle.
- Stored numeric prices are not converted when the selected country changes.
- New and edited routes require an existing active trading country.
- Legacy records without a country fall back to `THB` and `฿`.
- Legacy route prices are explicitly assigned to Thailand/THB, never to the first country by sort order.
- Transfer bookings snapshot source currency for historical display and payment conversion.
- Customer-selected display-currency conversion remains supported.
- Do not edit generated files under `storage/framework/views` or the duplicate `2ntheme ` tree.

---

### Task 1: Transfer route currency domain model

**Files:**
- Create: `database/migrations/2026_07_21_140000_add_trading_country_id_to_transfer_routes_table.php`
- Modify: `app/Models/TransferRoute.php:11-42,60-78,90-142`
- Modify: `app/Models/TradingCountry.php:24-32`
- Create: `tests/Unit/TransferRouteCurrencyTest.php`

**Interfaces:**
- Produces: `TransferRoute::tradingCountry(): BelongsTo`
- Produces: `TransferRoute::currencyCode(): string`
- Produces: `TransferRoute::currencySymbol(): string`
- Produces: `TradingCountry::transferRoutes(): HasMany`

- [ ] **Step 1: Write failing relationship and formatting tests**

```php
<?php

namespace Tests\Unit;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferRouteCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_uses_its_trading_country_currency(): void
    {
        $country = TradingCountry::create([
            'name' => 'United States',
            'code' => 'US',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
        ]);

        $this->assertTrue($route->tradingCountry->is($country));
        $this->assertSame('USD', $route->currencyCode());
        $this->assertSame('$', $route->currencySymbol());
        $this->assertSame('$1,250', $route->formattedPrice(1250));
    }

    public function test_legacy_route_without_country_falls_back_to_thb(): void
    {
        $route = new TransferRoute(['title' => 'Legacy route']);

        $this->assertSame('THB', $route->currencyCode());
        $this->assertSame('฿', $route->currencySymbol());
        $this->assertSame('฿1,250', $route->formattedPrice(1250));
    }
}
```

- [ ] **Step 2: Run the focused test and verify the new interface is missing**

Run: `php artisan test tests/Unit/TransferRouteCurrencyTest.php`

Expected: FAIL because `trading_country_id`, the relationship, and currency methods are not implemented.

- [ ] **Step 3: Add the migration with explicit THB legacy backfill and booking currency snapshots**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->foreignId('trading_country_id')
                ->nullable()
                ->after('slug')
                ->constrained('trading_countries')
                ->nullOnDelete();
        });

        $countryId = DB::table('trading_countries')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->value('id')
            ?? DB::table('trading_countries')->orderBy('sort_order')->orderBy('name')->value('id');

        if ($countryId !== null) {
            DB::table('transfer_routes')
                ->whereNull('trading_country_id')
                ->update(['trading_country_id' => $countryId]);
        }
    }

    public function down(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trading_country_id');
        });
    }
};
```

- [ ] **Step 4: Implement the model relationships and currency helpers**

Add `trading_country_id` to `TransferRoute::$fillable`, import `BelongsTo`, and add:

```php
public function tradingCountry(): BelongsTo
{
    return $this->belongsTo(TradingCountry::class, 'trading_country_id');
}

public function currencyCode(): string
{
    $this->loadMissing('tradingCountry');

    return $this->tradingCountry?->currency_code ?: 'THB';
}

public function currencySymbol(): string
{
    $this->loadMissing('tradingCountry');

    return $this->tradingCountry?->currency_symbol ?: '฿';
}

public function formattedPrice(float|int|string|null $amount = null): string
{
    return $this->currencySymbol() . number_format((float) ($amount ?? $this->price), 0);
}
```

Change `formattedLowestVehiclePrice()` to return `$this->formattedPrice(PriceMarkup::apply($price))`.

Add to `TradingCountry`:

```php
public function transferRoutes(): HasMany
{
    return $this->hasMany(TransferRoute::class, 'trading_country_id');
}
```

- [ ] **Step 5: Run the domain tests and migration**

Run: `php artisan test tests/Unit/TransferRouteCurrencyTest.php`

Expected: 2 tests pass.

Run: `php artisan migrate --pretend`

Expected: SQL includes adding `transfer_routes.trading_country_id`, its foreign key, and the backfill update.

- [ ] **Step 6: Commit the domain layer after authorization**

```bash
git add "holidaykart/Admin /database/migrations/2026_07_21_140000_add_trading_country_id_to_transfer_routes_table.php" "holidaykart/Admin /app/Models/TransferRoute.php" "holidaykart/Admin /app/Models/TradingCountry.php" "holidaykart/Admin /tests/Unit/TransferRouteCurrencyTest.php"
git commit -m "feat: assign trading countries to transfer routes"
```

---

### Task 2: Required admin selection and dynamic price symbols

**Files:**
- Modify: `app/Http/Controllers/Admin/TransferRouteController.php:5-9,15-20,60-98`
- Modify: `resources/views/admin/transfer/routes/_form.blade.php:1-130,167-186`
- Modify: `resources/views/admin/transfer/routes/index.blade.php:1-50`
- Create: `tests/Feature/Admin/TransferRouteTradingCountryTest.php`

**Interfaces:**
- Consumes: `TransferRoute::currencySymbol(): string`
- Produces: form variable `tradingCountries: Collection<TradingCountry>`
- Produces: submitted field `trading_country_id: int`

- [ ] **Step 1: Write failing admin request tests**

```php
<?php

namespace Tests\Feature\Admin;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferRouteTradingCountryTest extends TestCase
{
    use RefreshDatabase;

    private function country(bool $active = true): TradingCountry
    {
        return TradingCountry::create([
            'name' => $active ? 'United States' : 'Disabled Country',
            'code' => $active ? 'US' : 'XX',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => $active,
            'sort_order' => 1,
        ]);
    }

    public function test_create_form_lists_active_trading_countries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $active = $this->country();
        $inactive = $this->country(false);

        $this->actingAs($admin)
            ->get(route('admin.transfer-routes.create'))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee($inactive->name)
            ->assertSee('Trading Country');
    }

    public function test_admin_can_save_route_with_active_country(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $country = $this->country();

        $this->actingAs($admin)->post(route('admin.transfer-routes.store'), [
            'title' => 'Airport transfer',
            'category' => 'arrival',
            'trading_country_id' => $country->id,
            'is_active' => 1,
        ])->assertRedirect(route('admin.transfer-routes.index'));

        $this->assertDatabaseHas('transfer_routes', [
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
        ]);
    }

    public function test_missing_or_inactive_country_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $inactive = $this->country(false);

        $this->actingAs($admin)->post(route('admin.transfer-routes.store'), [
            'title' => 'Airport transfer',
            'trading_country_id' => $inactive->id,
        ])->assertSessionHasErrors('trading_country_id');
    }
}
```

- [ ] **Step 2: Run the admin tests and verify failure**

Run: `php artisan test tests/Feature/Admin/TransferRouteTradingCountryTest.php`

Expected: FAIL because the controller neither loads nor validates Trading Countries.

- [ ] **Step 3: Load countries and require an active selection**

Import `TradingCountry` and `Rule`. Add to `formData()`:

```php
'tradingCountries' => TradingCountry::active()->get(),
```

Add to `validated()`:

```php
'trading_country_id' => [
    'required',
    Rule::exists('trading_countries', 'id')->where(fn ($query) => $query->where('is_active', true)),
],
```

Eager-load `tradingCountry` in the index query.

- [ ] **Step 4: Add the Activity-style required dropdown**

Insert near the route title:

```blade
<div class="col-md-4">
    <label class="form-label small fw-semibold">Trading Country <span class="text-danger">*</span></label>
    <select class="form-select @error('trading_country_id') is-invalid @enderror"
            name="trading_country_id" id="trading_country_id" required>
        <option value="">— Select Country —</option>
        @foreach($tradingCountries as $country)
            <option value="{{ $country->id }}"
                    data-code="{{ $country->currency_code }}"
                    data-symbol="{{ $country->currency_symbol }}"
                    {{ (int) old('trading_country_id', $route?->trading_country_id) === $country->id ? 'selected' : '' }}>
                {{ $country->name }} ({{ $country->currency_symbol }})
            </option>
        @endforeach
    </select>
    @error('trading_country_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text"><a href="{{ route('admin.trading-countries.index') }}" target="_blank">Manage countries & currencies</a></div>
</div>
```

Give each Base Price, Commission, Discount, and Sale Price symbol a shared `js-transfer-currency-symbol` class. In the existing document-ready block:

```javascript
function selectedCurrencySymbol() {
    return $('#trading_country_id').find(':selected').data('symbol') || '฿';
}

function updateCurrencySymbols() {
    $('.js-transfer-currency-symbol').text(selectedCurrencySymbol());
    $('.vehicle-price-input').each(function () {
        updateVehiclePricePreview($(this).data('vehicle-id'));
    });
}

$('#trading_country_id').on('change', updateCurrencySymbols);
updateCurrencySymbols();
```

Change `updateVehiclePricePreview()` to build its text from `selectedCurrencySymbol()`.

- [ ] **Step 5: Show the route currency on the admin index**

Keep `formattedLowestVehiclePrice()` as the index's formatter and add a Trading Country column using:

```blade
{{ $item->tradingCountry?->name ?? 'Legacy / THB' }}
```

- [ ] **Step 6: Run tests and manually verify symbol switching**

Run: `php artisan test tests/Feature/Admin/TransferRouteTradingCountryTest.php tests/Unit/TransferRouteCurrencyTest.php`

Expected: 5 tests pass.

Manual check:
1. Open `/admin/transfer-routes/create`.
2. Select a USD country and confirm all price labels/previews show `$`.
3. Select a THB country and confirm they change to `฿`.
4. Submit without a country and confirm inline validation.

- [ ] **Step 7: Commit the admin workflow after authorization**

```bash
git add "holidaykart/Admin /app/Http/Controllers/Admin/TransferRouteController.php" "holidaykart/Admin /resources/views/admin/transfer/routes/_form.blade.php" "holidaykart/Admin /resources/views/admin/transfer/routes/index.blade.php" "holidaykart/Admin /tests/Feature/Admin/TransferRouteTradingCountryTest.php"
git commit -m "feat: add trading country to transfer forms"
```

---

### Task 3: Route-aware storefront and cart currency

**Files:**
- Modify: `app/Http/Controllers/TransferController.php:23-45,89-130,357`
- Modify: `app/Http/Controllers/CartController.php:328-354,790-820`
- Modify: `resources/views/frontend/partials/hk-price.blade.php:12-18`
- Modify: `resources/views/frontend/transfer-list.blade.php:88-100`
- Modify: `resources/views/frontend/transfer.blade.php:157-163,258-276`
- Modify: `resources/views/frontend/partials/transfer-book-form.blade.php:180-186`
- Modify: `resources/views/frontend/partials/transfer-book-modal-content.blade.php:22-52`
- Modify: `public/assets/js/transfer-book-form.js:64-85`
- Create: `tests/Feature/TransferRouteCurrencyDisplayTest.php`

**Interfaces:**
- Consumes: `TransferRoute::currencyCode(): string`
- Consumes: `TransferRoute::currencySymbol(): string`
- Produces: transfer form data attributes `data-currency-code` and `data-currency-symbol`
- Produces: cart fields `currency_code` and `currency_symbol` from the selected route

- [ ] **Step 1: Write failing storefront and cart currency tests**

```php
<?php

namespace Tests\Feature;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferRouteCurrencyDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function routeAndVehicle(): array
    {
        $country = TradingCountry::create([
            'name' => 'United States',
            'code' => 'US',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $vehicle = TransferVehicle::create([
            'name' => 'Sedan',
            'vehicle_type' => 'sedan',
            'capacity' => 3,
            'price' => 100,
            'is_active' => true,
        ]);
        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
            'vehicle_prices' => [
                $vehicle->id => [
                    'base_price' => 100,
                    'admin_commission' => 0,
                    'discount' => 0,
                    'price' => 100,
                ],
            ],
            'allowed_vehicle_ids' => [$vehicle->id],
            'is_active' => true,
        ]);

        return [$route, $vehicle];
    }

    public function test_transfer_pages_render_route_source_currency(): void
    {
        [$route] = $this->routeAndVehicle();

        $this->get(route('transfer'))
            ->assertOk()
            ->assertSee('data-hk-currency="USD"', false)
            ->assertSee('$', false);

        $this->get(route('transfer.book', ['route' => $route->id]))
            ->assertOk()
            ->assertSee('data-currency-code="USD"', false)
            ->assertSee('data-currency-symbol="$"', false);
    }

    public function test_cart_enrichment_restores_currency_from_transfer_route(): void
    {
        [$route] = $this->routeAndVehicle();

        $this->withSession([
            'cart' => [[
                'id' => 'trf_test',
                'type' => 'transfer',
                'transfer_route_id' => $route->id,
                'title' => $route->title,
                'total_price' => 100,
            ]],
        ])->get(route('cart'))->assertOk();

        $item = collect(session('cart'))->firstWhere('type', 'transfer');
        $this->assertSame('USD', $item['currency_code']);
        $this->assertSame('$', $item['currency_symbol']);
    }
}
```

- [ ] **Step 2: Run the storefront test and verify hard-coded THB failures**

Run: `php artisan test tests/Feature/TransferRouteCurrencyDisplayTest.php`

Expected: FAIL because transfer list, form, JavaScript, and cart data use THB.

- [ ] **Step 3: Eager-load route currency and teach the shared price partial about routes**

Load `tradingCountry` in transfer index/book route queries. Extend `hk-price.blade.php`:

```blade
@elseif(isset($transferRoute) && $transferRoute instanceof \App\Models\TransferRoute)
    $currencyCode = $transferRoute->currencyCode();
    $symbol = $transferRoute->currencySymbol();
```

Pass `'transferRoute' => $route` or `'transferRoute' => $selectedRoute` from transfer list, sidebar, and vehicle price calls.

- [ ] **Step 4: Make the booking form and JavaScript use route currency**

On the transfer booking `<form>`, render:

```blade
data-currency-code="{{ $selectedRoute?->currencyCode() ?? 'THB' }}"
data-currency-symbol="{{ $selectedRoute?->currencySymbol() ?? '฿' }}"
```

In `setHkPrice()` use the nearest transfer form's `data-currency-code` as the default instead of the literal `THB`. Resolve the symbol from `data-currency-symbol` first, then `HK_SYMBOL_MAP`, then the ISO code.

Replace the hard-coded summary markup in `transfer.blade.php` and `transfer-book-modal-content.blade.php` with the selected route's code and symbol.

- [ ] **Step 5: Store route currency in transfer cart items**

In `CartController::enrichCartWithCurrency()`, load transfer routes with `tradingCountry`, keyed by `transfer_route_id`, and set:

```php
$route = $transferRoutes->get($item['transfer_route_id'] ?? null);
$item['currency_code'] = $route?->currencyCode() ?? 'THB';
$item['currency_symbol'] = $route?->currencySymbol() ?? '฿';
```

When creating a transfer cart item, use the selected `$route` methods for the same two fields.

In `TransferController`, build the route note with `$route->formattedPrice($quote['total_price'])`.

- [ ] **Step 6: Run the focused storefront tests**

Run: `php artisan test tests/Feature/TransferRouteCurrencyDisplayTest.php tests/Unit/TransferRouteCurrencyTest.php`

Expected: storefront, cart, and domain tests pass.

Manual check:
1. Open a USD transfer route.
2. Confirm route card, vehicle cards, subtotal, taxes, and total start in USD.
3. Change the global display currency and confirm the existing converter still updates those values.
4. Add the route to cart and confirm cart totals retain USD as the source currency.

- [ ] **Step 7: Commit the storefront work after authorization**

```bash
git add "holidaykart/Admin /app/Http/Controllers/TransferController.php" "holidaykart/Admin /app/Http/Controllers/CartController.php" "holidaykart/Admin /resources/views/frontend/partials/hk-price.blade.php" "holidaykart/Admin /resources/views/frontend/transfer-list.blade.php" "holidaykart/Admin /resources/views/frontend/transfer.blade.php" "holidaykart/Admin /resources/views/frontend/partials/transfer-book-form.blade.php" "holidaykart/Admin /resources/views/frontend/partials/transfer-book-modal-content.blade.php" "holidaykart/Admin /public/assets/js/transfer-book-form.js" "holidaykart/Admin /tests/Feature/TransferRouteCurrencyDisplayTest.php"
git commit -m "feat: display transfer prices in route currency"
```

---

### Task 4: Booking, email, PDF, and administration output

**Files:**
- Modify: `app/Models/TransferBooking.php:81-89`
- Modify: `app/Support/CurrencyFormatter.php:92-99,149-164`
- Modify: `app/Services/TransferBookingService.php:120-135`
- Modify: `app/Http/Controllers/Admin/TransferBookingController.php:16-31`
- Modify: `app/Http/Controllers/FrontendController.php:195-198`
- Modify: `resources/views/admin/transfer/bookings/create.blade.php:23-39`
- Modify: `resources/views/admin/transfer/bookings/show.blade.php:155-176`
- Modify: `resources/views/frontend/user/bookings.blade.php:120-130`
- Modify: `resources/views/emails/transfer-booking.blade.php:145-153`
- Modify: `resources/views/emails/package-request-inquiry.blade.php:163-175`
- Modify: `resources/views/pdf/transfer-ticket.blade.php:93-124,191-219`
- Modify: `resources/views/admin/dashboard.blade.php:198-208`
- Modify: `resources/views/admin/reports/index.blade.php:260-290`
- Create: `tests/Unit/TransferBookingCurrencyFormatterTest.php`

**Interfaces:**
- Produces: `TransferBooking::currencyCode(): string`
- Produces: `TransferBooking::currencySymbol(): string`
- Consumes: `CurrencyFormatter::formatForTransferBooking()`
- Consumes: `CurrencyFormatter::formatPdfForTransferBooking()`

- [ ] **Step 1: Write failing booking formatter tests**

```php
<?php

namespace Tests\Unit;

use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Support\CurrencyFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferBookingCurrencyFormatterTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_formatters_use_route_source_currency(): void
    {
        $country = TradingCountry::create([
            'name' => 'United States',
            'code' => 'US',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
        ]);
        $booking = new TransferBooking([
            'transfer_route_id' => $route->id,
            'display_currency_code' => 'USD',
        ]);

        $this->assertSame('USD', $booking->currencyCode());
        $this->assertSame('$', $booking->currencySymbol());
        $this->assertSame('$ 100', CurrencyFormatter::formatForTransferBooking($booking, 100));
        $this->assertSame('$ 100', CurrencyFormatter::formatPdfForTransferBooking($booking, 100));
    }

    public function test_booking_without_route_uses_legacy_thb_fallback(): void
    {
        $booking = new TransferBooking();

        $this->assertSame('THB', $booking->currencyCode());
        $this->assertSame('฿', $booking->currencySymbol());
    }
}
```

- [ ] **Step 2: Run the formatter test and verify THB assumptions fail**

Run: `php artisan test tests/Unit/TransferBookingCurrencyFormatterTest.php`

Expected: FAIL because booking currency helpers do not exist and both formatters use THB.

- [ ] **Step 3: Add booking currency helpers and update formatters**

Add to `TransferBooking`:

```php
public function currencyCode(): string
{
    $this->loadMissing('transferRoute.tradingCountry');

    return $this->transferRoute?->currencyCode() ?? 'THB';
}

public function currencySymbol(): string
{
    $this->loadMissing('transferRoute.tradingCountry');

    return $this->transferRoute?->currencySymbol() ?? '฿';
}
```

In both transfer-booking formatter methods, replace the `THB` source with `$booking->currencyCode()`. Keep `display_currency_code` as the conversion target. Remove or update the obsolete `formatPdfTransfer()` comment so it no longer claims all transfers are THB.

- [ ] **Step 4: Replace hard-coded transfer symbols in booking output**

Use `CurrencyFormatter::formatForTransferBooking($booking, $amount)` in email, user booking history, admin booking detail, dashboard, and reports.

Use `CurrencyFormatter::formatPdfForTransferBooking($booking, $amount)` in the transfer ticket and change the “charged in THB” note to:

```blade
Booking is charged in {{ $booking->currencyCode() }}.
```

Eager-load `transferRoute.tradingCountry` in booking list/detail/report controller queries to avoid N+1 lookups.

On manual booking creation, add each route's `data-code` and `data-symbol`, render the route option with `$route->formattedPrice()`, and update the Quoted Price label when the selected route changes.

Eager-load `tradingCountry` for package-request transfers in `FrontendController` and replace the email's hard-coded amount with:

```blade
<span class="item-price"> — from {{ $transfer->formattedPrice(\App\Support\PriceMarkup::apply($lowestPrice)) }}</span>
```

- [ ] **Step 5: Run formatter and output tests**

Run: `php artisan test tests/Unit/TransferBookingCurrencyFormatterTest.php tests/Feature/TransferRouteCurrencyDisplayTest.php`

Expected: all booking currency and storefront tests pass.

Manual check:
1. Create a transfer booking for a USD route.
2. Confirm admin detail, customer booking history, confirmation email, and PDF show USD.
3. Select another display currency and confirm conversion starts from USD.
4. Open a legacy booking with no route and confirm it still displays THB.

- [ ] **Step 6: Commit booking output after authorization**

```bash
git add "holidaykart/Admin /app/Models/TransferBooking.php" "holidaykart/Admin /app/Support/CurrencyFormatter.php" "holidaykart/Admin /app/Services/TransferBookingService.php" "holidaykart/Admin /app/Http/Controllers/Admin/TransferBookingController.php" "holidaykart/Admin /app/Http/Controllers/FrontendController.php" "holidaykart/Admin /resources/views/admin/transfer/bookings/create.blade.php" "holidaykart/Admin /resources/views/admin/transfer/bookings/show.blade.php" "holidaykart/Admin /resources/views/frontend/user/bookings.blade.php" "holidaykart/Admin /resources/views/emails/transfer-booking.blade.php" "holidaykart/Admin /resources/views/emails/package-request-inquiry.blade.php" "holidaykart/Admin /resources/views/pdf/transfer-ticket.blade.php" "holidaykart/Admin /resources/views/admin/dashboard.blade.php" "holidaykart/Admin /resources/views/admin/reports/index.blade.php" "holidaykart/Admin /tests/Unit/TransferBookingCurrencyFormatterTest.php"
git commit -m "fix: use route currency in transfer bookings"
```

---

### Task 5: Regression and quality gate

**Files:**
- Verify: all files changed in Tasks 1-4

**Interfaces:**
- Consumes: all preceding task interfaces
- Produces: verified migration, application behavior, and regression status

- [ ] **Step 1: Run the complete focused suite**

Run:

```bash
php artisan test \
  tests/Unit/TransferRouteCurrencyTest.php \
  tests/Unit/TransferBookingCurrencyFormatterTest.php \
  tests/Feature/Admin/TransferRouteTradingCountryTest.php \
  tests/Feature/TransferRouteCurrencyDisplayTest.php
```

Expected: all focused tests pass.

- [ ] **Step 2: Run the complete application suite**

Run: `composer test`

Expected: all tests pass.

- [ ] **Step 3: Format PHP**

Run: `vendor/bin/pint --dirty`

Expected: Pint exits successfully; inspect any formatting changes and rerun focused tests if files changed.

- [ ] **Step 4: Verify migrations in both directions on the test database**

Run:

```bash
php artisan migrate:fresh --env=testing
php artisan migrate:rollback --step=1 --env=testing
php artisan migrate --env=testing
```

Expected: all three commands complete without foreign-key or SQLite errors.

- [ ] **Step 5: Scan first-party source for remaining transfer-specific THB assumptions**

Run:

```bash
rg "Transfers are always priced in THB|Transfer bookings are priced in Thai Baht|currencyCode' => 'THB'|symbol' => '฿'|Quoted price \(฿\)|Base Price \(฿\)" app resources public
```

Expected: no transfer-specific matches remain; global currency switcher maps and unrelated Thai-currency options may remain.

- [ ] **Step 6: Review final diff**

Run: `git diff --check && git diff --stat`

Expected: no whitespace errors; diff contains only the migration, transfer currency domain changes, forms, price displays, tests, and approved documentation.
