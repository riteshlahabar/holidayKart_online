# Transfer Trading Country Design

## Goal

Give every transfer route a required Trading Country selection, matching the Activity form. The selected country controls the currency symbol used for that route's vehicle prices and customer-facing transfer prices.

## Data Model

- Add a nullable `trading_country_id` foreign key to `transfer_routes`.
- Backfill existing routes specifically to Thailand/THB because all legacy transfer prices are denominated in baht.
- Keep the database column nullable for migration and rollback safety, while requiring it for all new and edited routes at the application layer.
- Add the field to `TransferRoute::$fillable` and add a `tradingCountry` relationship.
- Add the inverse `transferRoutes` relationship to `TradingCountry`.
- Use the existing country currency data rather than duplicating currency codes or symbols on transfer routes.
- Snapshot the source currency code and symbol on each transfer booking so later route edits or country deletion cannot reinterpret historical amounts.

## Admin Form

- Load active trading countries in the transfer route controller.
- Add a required Trading Country dropdown to transfer route create and edit forms.
- Match the Activity form's option labels, old-input handling, validation feedback, and link to country management.
- Attach each option's currency symbol as data.
- Replace hard-coded baht symbols in every route vehicle price label and preview with the selected country's symbol.
- Update all symbols immediately when the administrator changes the country.

## Validation and Saving

- Require `trading_country_id`.
- Accept only an existing, active trading country.
- Save the selected ID through the existing transfer route create/update flow.
- Preserve the submitted selection after validation errors.

## Customer-Facing Pricing

- Format route and vehicle prices using the route's trading-country currency symbol.
- Update transfer listing, detail, cart, checkout, booking confirmation, email, and ticket output wherever a route price is shown.
- Convert Razorpay charges from the route or booking's snapshotted source currency to INR.
- Use the current baht symbol only as a defensive fallback for legacy data with no related country.
- Do not perform currency conversion; stored route prices are interpreted in the selected trading country's currency.

## Error Handling

- If no active trading countries exist, the form shows an empty required dropdown and validation prevents saving.
- If a related country is later disabled, existing routes continue displaying its stored relationship, but administrators must choose an active country when editing.
- If a country is deleted, the foreign key becomes null and customer-facing formatting uses the legacy fallback until the route is edited.

## Verification

- Test creating and editing a transfer route with a valid country.
- Test rejection when the country is missing, unknown, or inactive.
- Test preservation of the selected country after validation failure.
- Test that changing the dropdown updates all admin price symbols and sale-price previews.
- Test that route prices use the selected symbol in transfer listings and booking outputs.
- Run the focused Laravel test suite and lint the modified PHP and Blade files.

## Scope

This change applies Trading Country per transfer route. It does not add currency conversion, change stored numeric prices, or assign currencies independently to transfer vehicles.
