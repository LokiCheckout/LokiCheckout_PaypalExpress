---
status: complete
---

# Return to the checkout after canceling Payflow Express at PayPal

**As a** customer,  
**I want to** return to the checkout when I cancel the Payflow Express payment or PayPal can not be started,  
**So that** I can choose another payment method without starting over.

## Acceptance Criteria

### when-paypal-can-not-be-started

**Given** I placed my order with `payflow_express` in the Loki Checkout  
**When** PayPal can not be started (for instance because of a PayPal API error)  
**Then** I am sent back to the checkout instead of the shopping cart.

*Tests: `Test/Playwright/payflow-express-test.spec.ts`, `Test/Unit/Plugin/ReturnToCheckoutAfterFailedStartPluginTest.php`.*

### when-payment-is-canceled-at-paypal

**Given** I was redirected to PayPal from the Loki Checkout  
**When** I cancel the payment at PayPal  
**Then** I am sent back to the checkout  
**And** my cart is still available.

*Tests: `payflow-express-test.spec.ts`, `Test/Unit/Plugin/ReturnToCheckoutAfterCancelPluginTest.php`.*

### when-payflow-express-was-started-elsewhere

**Given** I started Payflow Express from somewhere else than the Loki Checkout  
**When** I cancel the payment at PayPal  
**Then** I am sent back to the shopping cart, like in Magento core.

*Tests: `payflow-express-test.spec.ts` (return to the cart when the shopper cancels without coming from the checkout), `Test/Unit/Model/PendingCheckoutStorageTest.php`.*
