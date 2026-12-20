# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.2.0] - 20 December 2026
### Added
- Show the PayPal smart buttons as a fast checkout button at the top of the checkout
- Return the shopper to the checkout instead of the cart after cancelling or a failed start of Payflow Express
- Replay the checkout tasks (like the newsletter subscription) for Payflow Express orders
- Show an error message when PayPal or the token and authorization requests fail
- Show the pay later message as its own component that refreshes when the shipping method or coupon code changes

### Changed
- BREAKING: `PaypalExpressViewModel::getAmount()` and the `CheckoutState` constructor argument are removed; overrides of `paypal_express.phtml` must use `paypal_express_message.phtml` for the pay later message
- BREAKING: the `button_style` layout argument is replaced by the `js_data` item `buttonStyle`
- BREAKING: the `LokiCheckoutPaypalExpress` component data no longer contains `quoteId` and `customerId`
- Keep the shopper in the checkout when cancelling the PayPal smart buttons
- Remove the unused `RedirectResolver`
- Drop the unused `magento/module-payment` dev requirement

### Fixed
- Fix PayPal smart buttons not rendering because the button style and URLs were HTML-escaped inside the inline script
- Fix the PayPal token request using the wrong quote ID for logged-in customers, which could load another quote of the same customer
- Escape the PayPal SDK URL and only load the SDK when PayPal Express is enabled
- Escape CSS class output in the payment form
- Pass explicit trim characters for PHP 8.6 compatibility

## [1.1.0] - 16 November 2026
### Fixed
- Document Payflow Express limitations and unused redirect resolver
- Add `Magento_Quote` dependency and test dependencies
- Avoid empty afterPlaceOrder() in PayflowExpressRedirectTask
- Register Payflow Express redirect task globally to keep the core FinalStep tasks
- Only resolve PayPal review redirect for `paypal_express`

### Added
- Support `payflow_express` and `payflow_express_bml` via redirect before placing the order

## [1.0.5] - 09 November 2026
### Fixed
- Remove PHP 8.1 support, add PHP 8.5 support

## [1.0.4] - 24 September 2025
### Fixed
- Change containers into blocks to allow for caching
- Rename loki-components container to loki.components

## [1.0.3] - 02 September 2025
### Fixed
- Change loki-checkout.payment.payment-methods to loki-checkout.payment.methods

## [1.0.2] - 28 August 2025
### Fixed
- Add CI files
- Replace yireo/opensearch with yireo/opensearch-dummy in Gitlab CI

## [1.0.1] - 21 August 2025
### Fixed
- Replace LokiComponentsUtilBlockCssClass with LokiCssUtilsUtilCssClass
- Fix newlines after comments
- Add escaping of template code
- Document latest version of template

## [1.0.0] - 22 July 2025
### Fixed
- Rename PHP namespace from `Yireo_Loki*` to `Loki*`
- Rename composer package from `yireo/magento2-loki*` to `loki/magento2*`
- Bump loki/magento2-components to major 2.0

# 0.0.1 [8 July 2025]
- Initial release
