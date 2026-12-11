# Stop sending quote and customer IDs when requesting a PayPal token

- Date: 2026-12-11
- Status: Accepted

## Context
The PayPal Express button requested a token from the core controller `paypal/express/getTokenData` with the parameters `quote_id` (the masked quote ID) and `customer_id`. For guests, core resolves `quote_id` via the guest cart repository, which expects a masked ID. For logged-in customers, core resolves it via `CartRepositoryInterface::get()`, which expects the numeric quote ID. Passing a masked ID there could load a different (older) quote of the same customer, or fail with `NoSuchEntityException`, which breaks the button. The `customer_id` parameter is ignored by core (it uses the user context), so exposing the customer entity ID to the page served no purpose.

## Decision
`PaypalExpressViewModel::getJsData()` no longer returns `quoteId` and `customerId`, and the JS component no longer posts `quote_id` and `customer_id`. Without `quote_id`, core falls back to the session quote, which is the quote shown in the Loki Checkout. This was chosen over mapping the ID per customer type (masked for guests, numeric for customers) because it is simpler and exposes no IDs.

## Consequences
- Backward compatibility: breaking for customizations reading `quoteId` or `customerId` from the `LokiCheckoutPaypalExpress` Alpine component data.
- Templates and layout: `view/frontend/templates/script/component/paypal-express-component.phtml` changed (version 1.2.0).
- Behavior: the PayPal token is always created for the current session quote.

## Upgrade notes
Theme overrides of `paypal-express-component.phtml` should drop `quote_id` and `customer_id` from the token request.
