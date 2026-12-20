# Return to the checkout after Payflow Express and replay checkout tasks

- Date: 2026-12-20
- Status: Accepted

## Context
`payflow_express` and `payflow_express_bml` leave the Loki Checkout before the order is placed (`PayflowExpressRedirectTask`). When the shopper cancels at PayPal, or when SetExpressCheckout fails, the core controllers send the shopper to the shopping cart instead of the checkout. The order is placed by the core controllers, so the `afterPlaceOrder()` tasks of the checkout (like the newsletter subscription) never ran.

## Decision
The module now has its own `Model\PendingCheckoutStorage`, set by `PayflowExpressRedirectTask` with the ID of the quote that was sent to PayPal. It is stored in the checkout session under its own key, so it works next to `LokiCheckout_Paypal` without sharing state. Three plugins use it, all in the frontend area:
- `ReturnToCheckoutAfterCancelPlugin` on `Magento\Paypal\Controller\Payflowexpress\Cancel` redirects to `checkout`.
- `ReturnToCheckoutAfterFailedStartPlugin` on `Magento\Paypal\Controller\Payflowexpress\Start` redirects to `checkout` when the core controller redirected to the cart.
- `RunCheckoutTasksPlugin` around `Magento\Paypal\Model\PayflowExpress\Checkout::place()` replays the `newsletter` task before and all tasks after the order is placed, except `PayflowExpressRedirectTask`. Failing tasks are logged and do not stop the order.

The plugins are bound to the Payflow classes instead of the shared express base classes, and only act for the marked quote. Shortcut-button flows (`button` payment info) clear the marker. Writing own plugins was chosen over a composer dependency on `LokiCheckout_Paypal`.

## Consequences
- Backward compatibility: none for public API.
- Changed method signatures: `PayflowExpressRedirectTask::__construct()` has an extra `PendingCheckoutStorage` argument.
- Configuration, DI: `etc/di.xml` (session proxy), `etc/frontend/di.xml` (plugins, replayed tasks). New dependencies `magento/module-checkout`, `laminas/laminas-http` and `psr/log`.
- Behavior: shoppers return to the checkout after cancelling or a failed start; the newsletter subscription is processed for Payflow Express orders. Other `afterPlaceOrder()` tasks are run as well.

## Upgrade notes
Modules that extend `PayflowExpressRedirectTask` must pass the new constructor argument.
