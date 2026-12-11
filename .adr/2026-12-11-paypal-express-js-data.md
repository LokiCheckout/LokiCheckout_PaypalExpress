# Pass PayPal Express URLs and button style through component JS data

- Date: 2026-12-11
- Status: Accepted

## Context
`view/frontend/templates/script/component/paypal-express-component.phtml` printed the controller URLs and the button style into the inline script with `$escaper->escapeHtml()`. HTML escaping is the wrong context for JavaScript: the button style became `JSON.parse('{&quot;layout&quot;:...}')`, which throws, so the PayPal Express buttons could not render. URLs with query strings would break the same way.

## Decision
`PaypalExpressViewModel::getJsData()` now returns `tokenUrl`, `authorizeUrl` and `cancelUrl`, and the button style is passed as `js_data.buttonStyle` on the block `loki-checkout.payment.methods.paypal_express.form`. Loki Components encodes this data safely into the component, so the inline script contains no PHP output anymore. `initButtons()` returns early when the PayPal SDK is not loaded.

## Consequences
- Backward compatibility: the `button_style` argument of the block `loki-checkout-paypal-express.script.components.paypal_express` is no longer read.
- Changed method signatures: `PaypalExpressViewModel::__construct()` gets an extra `Magento\Framework\UrlInterface $url` argument.
- Templates and layout: `paypal-express-component.phtml` (version 1.2.0) and `loki_checkout_block_payment_methods.xml` changed.
- Behavior: the PayPal Express buttons render again.

## Upgrade notes
Layout customizations of the button style must move from the `button_style` argument of `loki-checkout-paypal-express.script.components.paypal_express` to the `js_data` argument (item `buttonStyle`) of `loki-checkout.payment.methods.paypal_express.form`.
