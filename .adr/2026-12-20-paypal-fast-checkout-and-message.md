# PayPal fast checkout button, hardened smart buttons and a refreshing pay later message

- Date: 2026-12-20
- Status: Accepted

## Context
The PayPal smart buttons were only available inside the payment method. The cancel handler navigated to core `paypal/express/cancel`, which redirects to the cart, and failures of PayPal or of the token and authorization requests were not shown. The pay later message was rendered inside the payment form with the amount at render time, so it became stale when the shipping method or coupon code changed.

## Decision
- A block `loki-checkout-paypal-express.fast-checkout.button` is added to `loki-checkout.fast_checkout` (`view/frontend/layout/loki_checkout.xml`, template `fast_checkout/paypal-express.phtml`). It reuses the Alpine component `LokiCheckoutPaypalExpress` and the existing `PaypalExpressViewModel`. It is only rendered when the in-context checkout is enabled and `ViewModel\PaypalSdk::isEnabled()` is true (`ViewModel\FastCheckout`). It sets the JS data `blockPlaceOrder` to false so that it does not invalidate the checkout.
- The component now has `onError`, shows an `errorMessage` for failed requests, and `onCancel` calls the cancel URL with `redirect: 'manual'` so that the shopper stays in the checkout.
- The pay later message moves to its own block and component `loki-checkout.payment.methods.paypal_express.additional` (`PaypalMessageViewModel`), which is a target of `loki-checkout.shipping.methods` and `loki-checkout.sidebar.coupon_code`, so it is refreshed without re-rendering the buttons.

## Consequences
- Backward compatibility: `PaypalExpressViewModel::getAmount()` and its `CheckoutState` constructor argument are removed (the constructor is now `FormKey`, `UrlInterface`). Theme overrides that read the amount in `paypal_express.phtml` must use the new message block.
- Templates and layout: `paypal_express.phtml` (1.3.0) no longer contains the message, `paypal-express-component.phtml` (1.3.0) changed, and `paypal_express_message.phtml` and `fast_checkout/paypal-express.phtml` are new.
- Configuration and DI: `etc/loki_components.xml` has two new components and two extra targets on core components.
- Behavior: shoppers can start PayPal at the top of the checkout; cancelling no longer leaves the checkout.

## Upgrade notes
Move overrides of the pay later message to `paypal_express_message.phtml`, and add the new `errorMessage`, `blockPlaceOrder` JS data to custom copies of the component template.
