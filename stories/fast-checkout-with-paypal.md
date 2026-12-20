---
status: complete
---

# Pay faster with PayPal

**As a** customer,  
**I want to** see the PayPal smart buttons at the top of the checkout,  
**So that** I can pay without filling in the checkout steps first.

## Acceptance Criteria

### when-in-context-checkout-is-enabled

**Given** PayPal Express Checkout is enabled with the in-context checkout and the PayPal SDK is available  
**When** the checkout is loaded  
**Then** the PayPal smart buttons are shown in the "Pay faster with" block (`loki-checkout.fast_checkout`)  
**And** they do not prevent me from placing an order with another payment method.

*Tests: `Test/Playwright/paypal-express-buttons-test.spec.ts` (render PayPal smart buttons in the fast checkout), `Test/Unit/ViewModel/FastCheckoutTest.php`.*

### when-paypal-express-is-not-available

**Given** PayPal Express Checkout is disabled or the classic (non in-context) checkout is used  
**When** the checkout is loaded  
**Then** no PayPal button is added to the "Pay faster with" block.

*Tests: `paypal-express-buttons-test.spec.ts` (not load the PayPal SDK when PayPal Express is disabled), `FastCheckoutTest`.*
