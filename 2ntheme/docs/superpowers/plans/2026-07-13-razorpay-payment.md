# Razorpay Payment Module Implementation Plan

> **For agentic workers:** Execute task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add Razorpay online payments to HolidayKart cart checkout and Pay now for unpaid package/transfer bookings, with admin key settings.

**Architecture:** HolidayKart-native module using Agrothma’s create-order + Checkout.js + signature verify. Cart checkout stores a `payment_sessions` row with prepared booking payloads; bookings are created only after verify as Paid + Confirmed. Pay now links a session to an existing unpaid booking.

**Tech Stack:** Laravel 13, `razorpay/razorpay`, Checkout.js, `Setting` model for config

**Spec:** `docs/superpowers/specs/2026-07-13-razorpay-payment-design.md`

---

## File map

| File | Responsibility |
|---|---|
| `composer.json` | Add `razorpay/razorpay` |
| `config/razorpay.php` | Env fallback keys (optional) |
| `database/migrations/*_create_payment_sessions_table.php` | payment_sessions |
| `database/migrations/*_add_payment_fields_to_bookings_tables.php` | payment fields on bookings + transfer_bookings |
| `app/Models/PaymentSession.php` | Session model |
| `app/Models/Booking.php` | New fillable fields |
| `app/Models/TransferBooking.php` | payment_status + payment fields |
| `app/Services/RazorpayService.php` | Config, create order, verify signature |
| `app/Services/PaymentCheckoutService.php` | Fulfill cart/pay-now after verify |
| `app/Http/Controllers/RazorPayController.php` | pay page, create-order, verify, cancel, pay-now start |
| `app/Http/Controllers/CartController.php` | Branch to payment session when enabled |
| `app/Http/Controllers/Admin/SettingController.php` | Save Razorpay settings |
| `app/Services/BookingService.php` | Allow paid/confirmed create + paid notification copy |
| `app/Services/TransferBookingService.php` | payment_status on create; confirm notify |
| `resources/views/admin/settings/*` | Razorpay admin form |
| `resources/views/payment/razorpay.blade.php` | Checkout.js page |
| `resources/views/frontend/cart.blade.php` | (if needed) messaging |
| `resources/views/frontend/user/bookings.blade.php` | Pay now buttons |
| `resources/views/frontend/cart-success.blade.php` | Pay now if unpaid leftovers |
| `routes/web.php` | Razorpay + pay-now routes |

---

### Task 1: Package + migrations + models

- [ ] Require `razorpay/razorpay`
- [ ] Create `payment_sessions` migration and payment fields migration
- [ ] Add `PaymentSession` model; update `Booking` / `TransferBooking`

### Task 2: RazorpayService + admin settings

- [ ] `RazorpayService` reads `Setting` keys: `razorpay_enabled`, `razorpay_mode`, `razorpay_key`, `razorpay_secret` (mode selects test/live key pairs: `razorpay_test_key`, `razorpay_test_secret`, `razorpay_live_key`, `razorpay_live_secret`)
- [ ] Admin settings form + `SettingController` validation/save
- [ ] Sidebar/settings page section

### Task 3: Payment fulfill + RazorPayController

- [ ] `PaymentCheckoutService::fulfillCartSession` / `fulfillBookingSession`
- [ ] Controller: show pay page, createOrder, verifyPayment, cancel
- [ ] Routes under `/payment/razorpay/...`

### Task 4: Cart checkout integration

- [ ] When enabled: after validation + file store + payload build, create session + redirect to pay page (no bookings yet)
- [ ] When disabled: existing checkout unchanged
- [ ] Zero payable amount: create bookings as Paid/Confirmed without Razorpay

### Task 5: Pay now + UI + notifications

- [ ] Pay now for package + transfer unpaid
- [ ] Buttons on My Bookings + success pages
- [ ] On paid create/fulfill: Paid + Confirmed + WhatsApp/email (confirmed wording)

### Task 6: Smoke test + commit

- [ ] `php artisan migrate`
- [ ] Route list includes razorpay routes
- [ ] Commit HolidayKart Razorpay changes only

---

## Notes for implementer

- Charge currency: **INR** (convert cart total to INR via `ExchangeRateService` when item currency ≠ INR).
- Idempotent verify: if session already `paid`, redirect success without recreating bookings.
- Store prepared booking payloads (not raw Request) in `cart_payload` so file paths survive after checkout POST.
- CSRF: verify routes may use GET redirect from Checkout handler (like Agrothma) or POST with token; prefer GET verify with signature check (signature is the auth).
