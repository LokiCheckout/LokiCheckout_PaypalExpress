# PayPal Express (core `Magento_Paypal`) in the Loki Checkout

## Scope
| Admin product | Method code | Handled by |
|---|---|---|
| PayPal Express Checkout with in-context / smart buttons (`payment/paypal_express/in_context = 1`) | `paypal_express` | this module |
| PayPal Express Checkout Payflow Edition (with Payflow Pro, Payflow Link or Payments Advanced) | `payflow_express` | this module |
| PayPal Credit for the Payflow Edition | `payflow_express_bml` | this module |
| PayPal Payments Standard, Payments Pro Hosted Solution, Billing Agreement | `paypal_express` (classic), `hosted_pro`, `paypal_billing_agreement` | `LokiCheckout_Paypal` |
| Payments Advanced, Payflow Pro, Payflow Link | `payflow_advanced`, `payflowpro`, `payflow_link` | `LokiCheckout_PaypalPayflow` |

## Express Checkout (`paypal_express`, in-context)
- The smart buttons are rendered by the Loki component `loki-checkout.payment.methods.paypal_express.form`.
- The smart buttons are also rendered in the block `loki-checkout.fast_checkout` (block `loki-checkout-paypal-express.fast-checkout.button`, only when the in-context checkout is enabled and the SDK is available). It uses the same Alpine component and sets the JS data `blockPlaceOrder` to `false` so that the checkout is not invalidated.
- The smart buttons handle `onError` and `onCancel` (the cancel URL is called without following the redirect, so the shopper stays in the checkout).
- The pay later message is the block/component `loki-checkout.payment.methods.paypal_express.additional`, a target of `loki-checkout.shipping.methods` and `loki-checkout.sidebar.coupon_code`.
- There is no redirect resolver: the smart buttons post to core `paypal/express/onAuthorization`, which returns the `redirectUrl` (review or success page) that the Alpine component follows. The classic `paypal_express` redirect (without in-context) is handled by `LokiCheckout_Paypal` (`ExpressRedirectTask`).

## Express Checkout Payflow Edition (`payflow_express`, `payflow_express_bml`)
- Magento only offers `payflow_express` when `paypal_express` is not available (`Magento\Paypal\Model\PayflowExpress::isAvailable()`), and it requires Payflow Pro, Payflow Link or Payments Advanced to be active (`Magento\Paypal\Model\Config::isMethodAvailable()`); `payflow_express_bml` additionally requires `payflow_express` to be active.
- Like Payments Standard, PayPal needs a token before the payment can be authorized, so the order cannot be placed first. `Step\FinalStep\Task\PayflowExpressRedirectTask` saves the quote and throws a `RedirectException` **before** `placeOrder()`: `payflow_express` goes to core `paypal/payflowexpress/start`, `payflow_express_bml` to core `paypal/payflowbml/start` (which forwards to `payflowexpress/start` with `bml=1`). No extra parameters are needed.
- The core controllers run SetExpressCheckout, and `paypal/payflowexpress/return` places the order (or shows the Luma page `paypal/payflowexpress/review` when the order review step is not skipped). `Plugin\RunCheckoutTasksPlugin` replays the Loki `afterPlaceOrder()` tasks for these orders (see below).
- The task is registered in `LokiCheckout\Core\Step\FinalStep\TaskListing` in both the global `etc/di.xml` and `etc/frontend/di.xml` (Core declares its tasks in both files, so an area-specific `tasks` argument replaces the global one and the frontend items are merged with the Core frontend tasks) with `sortOrder="10000"`, so all other FinalStep `beforePlaceOrder()` checks (agreements, reCAPTCHA) run before the checkout is left.

### Returning to the checkout
- `PayflowExpressRedirectTask` stores the quote ID in `Model\PendingCheckoutStorage` (checkout session key `loki_checkout_paypal_express_pending_quote_id`).
- Plugins on `Magento\Paypal\Controller\Payflowexpress\Cancel` and `Start` send the shopper to `checkout` instead of `checkout/cart` when the marked quote is in the session. Without the marker (for instance a shortcut button elsewhere) the core behavior is kept. The `button` payment info clears the marker.
- `Plugin\RunCheckoutTasksPlugin` (around `Magento\Paypal\Model\PayflowExpress\Checkout::place()`) replays the `newsletter` task before and all tasks' `afterPlaceOrder()` after the order is placed, like `LokiCheckout_Paypal` does for Payments Standard.
- `Payment\Icon\IconResolver` shows the PayPal icon for `paypal_express`, `payflow_express` and `payflow_express_bml`.

### Limitations
- The order is placed by the core controllers, so other `beforePlaceOrder()` tasks than `newsletter` are not replayed.
- A real PayPal round trip is not covered by the automated tests; they use a fake PayPal SDK and dummy Payflow credentials.
