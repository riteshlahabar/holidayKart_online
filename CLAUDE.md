# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

HolidayKart is a B2C travel booking site (tour packages, activities, airport/city transfers, hotels, blog) with admin and vendor panels. Laravel 13, server-rendered Blade, jQuery/Bootstrap, deployed on cPanel shared hosting.

## Work in the root app, not `2ntheme/`

`2ntheme/` is a tracked, older full copy of this Laravel app. It lacks GST state handling, the custom package builder and transfer currencies. Exclude it from searches and edits unless asked. The root app is the superset. `docs/superpowers/` specs sometimes give the project path as `2ntheme`, but the features they describe are in the root app.

`_temp_html/` and `comming soon/` are static HTML, not part of the app.

## Commands

PHP **8.4.1+** is required: `composer.json` says `^8.3`, but `composer.lock` pins Symfony 8.1, so `composer install` fails on 8.3. The root has no `.env.example` (so `composer setup` cannot create `.env`); copy `2ntheme/.env.example` to `.env`.

```bash
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
php artisan queue:listen            # needed if QUEUE_CONNECTION is not sync

php artisan test                                       # in-memory sqlite
php artisan test --filter=TaxCalculatorTest            # one class or method
php artisan test tests/Unit/TaxCalculatorTest.php      # one file
vendor/bin/pint --dirty                                # format changed files
php artisan db:check-tables                            # list tables that migrations define but the DB lacks
```

Scheduled commands are registered in `bootstrap/app.php`: `bookings:send-driver-details` (every 5 minutes) and `custom-packages:prune` (daily).

There is no front-end build to run. Vite/Tailwind is only referenced by the unused `welcome.blade.php`. Site CSS/JS is hand-written in `public/assets/` and `public/admin_assets/` and loaded with `asset()`.

### Tests

Many unit tests `file_get_contents()` a Blade, JS or PHP file and assert that an exact string is present, including `?v=` numbers. Refactoring or a version bump can therefore break tests without changing behaviour. Some already fail on a clean checkout (stale strings in `ActivityTaxDisplayScriptTest`, `CartTaxAggregationTest`, `PackageTransferSearchAndInquiryTest`, `TransferTaxAssetsTest`, `PackageRequestSidebarOrderTest`; `ExampleTest` hits `/` without migrating; `CouponDiscountTest` needs live exchange rates). Compare against a baseline run before blaming your change.

## Architecture

All routes are in `routes/web.php`; there is no API. The layering is uneven: some controllers use Services and Repositories (bound in `AppServiceProvider`), others query Eloquent directly. `CartController` and `CustomPackageController` hold much of the business logic.

### Three login guards

- `web` → `User`: admin panel at `/admin`. Protected by `role:` plus `permission:<section>`; super_admin and admin bypass permissions, other roles need the key in `users.permissions`.
- `customer` → `Customer`: `/account`. Guests can also check out.
- `vendor` → `Vendor`: `/vendor`, accepting or rejecting assigned bookings.

Always name the guard for customers and vendors (`Auth::guard('customer')`); plain `auth` means admin.

### Two product and booking families

- **Packages and activities** are both `TravelPackage` rows, separated by `type` (`package` / `activity`), with separate admin controllers. Both book into `Booking` (`HK-…` reference) through `BookingService`. Activities can be SIC (shared), PVT (private, with vehicles) or ticket-only, with routes, spots and rates in JSON columns. `TravelPackageFormService` validates and normalises the admin form for both types.
- **Transfers** are `TransferRoute` + `TransferVehicle`, with vehicle prices per route. They book into `TransferBooking` through `TransferBookingService`.

The two booking tables differ: `bookings.booking_status` uses `Confirmed`, while `transfer_bookings.status` uses `confirmed`. A booking change usually has to be made in both families, including their email, PDF ticket and WhatsApp output.

**Custom packages** (`/packages/custom/*`, `hk-custom-package.js`) combine transfers and activities day by day. They are booked as a `Booking` against a placeholder package with slug `custom-package`, with details in `activity_meta`. Packages the customer explicitly saves live in `custom_package_saves`. Unfinished progress of logged-in customers is autosaved to `custom_package_drafts` (one row per customer, see `CustomPackageDraftService`) and restored after login. Both expire after 7 days.

### Pricing pipeline

Quotes are computed server-side, in this order:

1. Base price from the model, in the product's **trading country currency** (often THB).
2. `PriceMarkup::apply()` adds a hidden customer markup (setting `customer_price_markup_percent`, default 4%). It is applied to unit and vehicle prices. Methods named `customer*` and `routeActivityVehiclePrice()` already include it, so do not apply it twice. `PriceMarkup::applyQuote()` is deliberately a no-op.
3. `TaxCalculator` applies the linked taxes. With a billing state, combined GST becomes CGST+SGST when it matches the seller state (`IndianStates::sellerState()`), otherwise IGST.
4. `QuoteDisplayRounding::apply()` rounds each line to 2 decimals and recomputes the total from them.

Entry points are `BookingService::quotePackage()` and `TransferBookingService::quoteFromSubtotal()`. The browser repeats this logic in `gst-tax.js`, `activity-booking.js`, `cart-activity.js` and `cart-points.js`, so change PHP and JS together.

The customer's display currency (`display_currency_code`) is separate from the stored currency. Format through `CurrencyFormatter`, using its `formatPdf*` methods in PDFs because the PDF font lacks some symbols. `ExchangeRateService` caches live rates for a day and returns the amount **unconverted** if rates are unavailable.

Amounts are stored as decimals in major units, not paise; paise are used only when calling Razorpay.

### Cart, checkout and payment

The cart is an array in the session. `CartController::checkout()` validates it, allocates coupon and points discounts across items, and builds a list of pending bookings. Then:

- **Razorpay enabled:** the list is saved in `PaymentSession.cart_payload`, always charged in INR. Bookings are created only after `RazorPayController::verify()` calls `PaymentCheckoutService::fulfillCartSession()`.
- **Razorpay disabled, or nothing to pay:** `checkout()` creates the bookings immediately.

Coupon usage and points are handled separately in both branches, so keep them in step. "Pay now" on an existing booking uses the same `PaymentSession` with type `booking` or `transfer_booking`.

### Settings are in the database

`Setting::get()/set()` is a key/value table that holds site content, homepage sections, the Razorpay and WhatsApp credentials, points and the markup. Each `get()` is an uncached query, so avoid calling it in loops. Homepage content is read through `PageSettings`.

SMTP config comes from `smtp_settings` and overrides `MAIL_*` at boot. A `MessageSending` listener in `AppServiceProvider` throws when SMTP is missing or disabled, so no mail sends locally until it is configured in the admin panel.

### Themes

The setting `frontend_theme` (`modern` / `classic`) selects the homepage view and the header/footer under `frontend/partials/{modern,classic}`. Other pages share one view, with overrides in `holidaykart-classic.css`. Check UI changes in both themes.

## Conventions

- Bump the `?v=N` query string on every `asset()` include of a JS/CSS file you change; browsers cache them otherwise. The same file can be included from several views.
- Ticket PDFs are built only by `BookingPdfService` (website, email and WhatsApp share it). Access goes through `BookingPdfAccess`: use `signedUrl()` for links sent to customers and `remember()` after creating a booking, because a plain reference URL needs the owner, staff or the session that booked.
- Uploads go to `public/uploads/` (no `storage:link`) and are recorded as relative paths. Render images with `MediaUrl::publicUrl()`.
- The web root is the project root: `.htaccess` rewrites into `public/`. The `database/*.sql` files are older manual snapshots; use the migrations for the current schema.
