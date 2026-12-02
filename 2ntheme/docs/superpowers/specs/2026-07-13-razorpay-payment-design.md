# Razorpay Payment Module — HolidayKart Design

**Date:** 2026-07-13  
**Project:** `holidaykart/2ntheme`  
**Reference:** Agrothma AdminPanel Razorpay (`RazorPayController`, Checkout.js create-order + signature verify)

## Goal

Customers pay online via Razorpay at cart checkout and via **Pay now** on unpaid bookings. On successful payment: mark **Paid**, set **Confirmed**, and send existing confirmation WhatsApp/email. Admin configures Razorpay keys in the HolidayKart admin panel.

## Decisions (agreed)

| Topic | Choice |
|---|---|
| Where to pay | Cart checkout + Pay now (My Bookings / success page) |
| After success | Paid + Confirmed + existing WhatsApp/email |
| Scope | Packages/activities **and** transfers |
| Checkout vs create | Payment session first; create bookings only after verify |
| When enabled | Online payment **required** at checkout (no book-without-paying) |
| Approach | HolidayKart-native module using Agrothma’s Razorpay verify pattern |

## Architecture

HolidayKart-native Razorpay integration (not a full Agrothma multi-gateway port):

| Piece | Role |
|---|---|
| Admin Payment / Razorpay settings | Enable/disable, test/live mode, API key, API secret (stored via `Setting`, same pattern as SMTP) |
| `payment_sessions` table | Durable pending payment for cart checkout or Pay now |
| `RazorPayController` | Create order, verify signature, cancel — patterned on Agrothma |
| Checkout (gateway on) | Validate cart → session + Razorpay order → Checkout.js → verify → create bookings Paid/Confirmed → notify → clear cart → success |
| Pay now | Session linked to existing unpaid booking → verify → Paid/Confirmed + notify |
| Transfers | Add `payment_status` and payment ref fields to match packages |

When Razorpay is **disabled** in admin: keep today’s unpaid checkout so the site does not break.

## Data model

### `payment_sessions`

- `id`, `uuid` (public id)
- `type`: `cart` | `booking` | `transfer_booking`
- `amount`, `currency` (INR for Razorpay; amount stored in major units, order created in paise)
- `status`: `pending` | `paid` | `failed` | `cancelled`
- `cart_payload` (JSON, for `cart` type — full snapshot needed to create bookings after verify)
- `booking_id` / `transfer_booking_id` (nullable, for Pay now)
- Customer contact fields (name, email, phone) as needed for Checkout prefill and booking creation
- `razorpay_order_id`, `razorpay_payment_id`, `razorpay_signature`
- timestamps

### `bookings` additions

- `payment_method` (e.g. `razor_pay`)
- `payment_transaction_id`
- `payment_session_id` (nullable)

### `transfer_bookings` additions

- `payment_status` (default `Pending`)
- `payment_method`, `payment_transaction_id`, `payment_session_id`

## Admin UI

- New **Payment / Razorpay** section under Admin Settings (alongside SMTP-style config)
- Fields: status (on/off), mode (test/live), API key, API secret
- Clear validation when enabling without keys

## Frontend

- Cart: when Razorpay enabled, checkout always opens Razorpay (required)
- My Bookings + booking success: **Pay now** when `payment_status` is not Paid
- After success: Razorpay handler redirects to HolidayKart success page showing Paid/Confirmed

## Flows

### Cart checkout (Razorpay on)

1. Validate cart + contact (reuse current CartController rules)
2. Create `payment_sessions` with cart snapshot + amount + currency
3. Create Razorpay order (`amount` in paise, `payment_capture` = 1)
4. Open Checkout.js with order id and key
5. On success → `verifyPayment`: verify signature; if captured and amounts match → create all package and transfer bookings as **Paid / Confirmed** → existing WhatsApp/email → mark session `paid` → clear cart → success page
6. Cancel/fail → session `cancelled`/`failed`, **no bookings**, return to cart with message

### Pay now (existing unpaid booking)

1. Create session linked to that package or transfer booking
2. Same create-order → Checkout → verify
3. Update booking: Paid + Confirmed + transaction id → send confirmation notifications → success UI

## Error handling

- Missing/invalid keys: clear admin and checkout errors; no silent fail
- Signature mismatch or payment not captured: do not create or confirm bookings
- Idempotency: if session already `paid`, ignore duplicate verify
- Amount mismatch between session and Razorpay payment: reject verify

## Dependencies

- Composer: `razorpay/razorpay` (same family as Agrothma `^2.5`)
- Frontend: `https://checkout.razorpay.com/v1/checkout.js`

## Out of scope

- Other gateways (Stripe, PayPal, etc.)
- Partial payments / deposits
- Refunds via Razorpay API (admin can still set Refunded manually)
- Changing vendor assignment flows beyond Paid/Confirmed + existing notifications

## Test plan

1. Admin: save test keys, enable gateway
2. Cart: successful payment creates all bookings Paid/Confirmed and sends notifications
3. Cart: cancel/fail creates no bookings; cart remains
4. Pay now on unpaid package booking
5. Pay now on unpaid transfer booking
6. Multi-item cart: one payment creates all bookings after verify
7. Double-submit verify does not duplicate bookings
8. Gateway disabled: existing unpaid checkout still works
