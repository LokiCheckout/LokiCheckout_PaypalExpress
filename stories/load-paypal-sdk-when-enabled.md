---
status: complete
---

# Load the PayPal SDK only when needed

**As a** shop owner,  
**I want to** load the PayPal JavaScript SDK only when PayPal Express is enabled and configured,  
**So that** shoppers do not load third-party scripts and no JavaScript errors occur without a PayPal client ID.

## Acceptance Criteria

### when-paypal-express-is-enabled

**Given** PayPal Express Checkout is active and has a client ID  
**When** the checkout is loaded  
**Then** the PayPal SDK script is added once to the page.

*Tests: `Test/Playwright/paypal-express-buttons-test.spec.ts`, `Test/Unit/ViewModel/PaypalSdkTest.php`.*

### when-paypal-express-is-disabled-or-has-no-client-id

**Given** PayPal Express Checkout is not active or has no client ID  
**When** the checkout is loaded  
**Then** no PayPal SDK script is requested.

*Tests: `paypal-express-buttons-test.spec.ts` (not load the PayPal SDK when PayPal Express is disabled), `PaypalSdkTest`.*
