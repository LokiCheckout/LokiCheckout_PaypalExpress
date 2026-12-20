---
status: complete
---

# Show the PayPal icon

**As a** customer,  
**I want to** see the PayPal logo next to the PayPal Express payment methods,  
**So that** I can recognize them quickly.

## Acceptance Criteria

### when-paypal-express-method-is-shown

**Given** `paypal_express`, `payflow_express` or `payflow_express_bml` is available  
**When** the checkout shows this payment method  
**Then** the PayPal SVG icon is shown next to it.

*Tests: `Test/Unit/Payment/Icon/IconResolverTest.php`.*

### when-payment-method-is-not-from-paypal-express

**Given** a payment method that is not handled by this module  
**When** the checkout shows this payment method  
**Then** this module does not add an icon.

*Tests: `IconResolverTest`.*
