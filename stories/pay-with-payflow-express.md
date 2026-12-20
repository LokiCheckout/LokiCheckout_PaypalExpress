---
status: complete
---

# Pay with PayPal Express Checkout Payflow Edition

**As a** customer,  
**I want to** be redirected to PayPal when I place my order with PayPal Express Checkout Payflow Edition or PayPal Credit,  
**So that** I can pay with my PayPal account.

## Acceptance Criteria

### when-order-is-placed-with-payflow-express

**Given** `payflow_express` is available and I selected it  
**When** I place the order  
**Then** I am redirected to the core PayPal start route `paypal/payflowexpress/start`  
**And** no order is created yet  
**And** my cart is still available.

*Tests: `Test/Playwright/payflow-express-test.spec.ts`, `Test/Unit/Step/FinalStep/Task/PayflowExpressRedirectTaskTest.php`.*

### when-order-is-placed-with-paypal-credit

**Given** `payflow_express_bml` is available and I selected it  
**When** I place the order  
**Then** I am redirected to the core PayPal start route `paypal/payflowbml/start`.

*Tests: `payflow-express-test.spec.ts`, `PayflowExpressRedirectTaskTest`.*

### when-other-payment-method-is-used

**Given** I selected another payment method  
**When** I place the order  
**Then** this module does not redirect me.

*Tests: `PayflowExpressRedirectTaskTest` (nothing happens for other methods).*

### when-checkout-checks-fail

**Given** a checkout check (such as the terms and conditions) fails  
**When** I place the order with Payflow Express  
**Then** I stay in the checkout and am not redirected to PayPal.

*Tests: `Test/Integration/RegistrationTest.php` (the redirect task runs after the core tasks).*

### when-order-is-placed-after-paypal

**Given** I selected options handled after the order is placed (like the newsletter subscription)  
**When** I return from PayPal and the order is placed  
**Then** these checkout tasks are run for the new order.

*Tests: `Test/Unit/Plugin/RunCheckoutTasksPluginTest.php`, `RegistrationTest` (plugin registered). A real PayPal round trip is not tested.*
