---
status: complete
---

# Pay with the PayPal smart buttons

**As a** customer,  
**I want to** pay with the PayPal smart buttons in the checkout,  
**So that** I can pay with my PayPal account without leaving the checkout page until PayPal asks me to.

## Acceptance Criteria

### when-paypal-express-is-selected

**Given** PayPal Express Checkout is enabled with the in-context checkout (`payment/paypal_express/in_context`)  
**When** I select PayPal in the checkout  
**Then** the PayPal smart buttons are rendered with the configured style.

*Tests: `Test/Playwright/paypal-express-buttons-test.spec.ts` (render the buttons with the configured style), `Test/Unit/Component/PaypalExpress/PaypalExpressViewModelTest.php`.*

### when-token-is-requested

**Given** the PayPal smart buttons are shown  
**When** I click a button  
**Then** a token is requested for the quote of my checkout session  
**And** no quote ID or customer ID is sent.

*Tests: `Test/Playwright/paypal-express-buttons-test.spec.ts` (post no IDs), `PaypalExpressViewModelTest`.*

### when-payment-is-approved

**Given** I approved the payment at PayPal  
**When** PayPal returns to the checkout  
**Then** I am sent to the URL returned by Magento (the review page or the success page).

*Tests: `paypal-express-buttons-test.spec.ts` (follow the redirect URL after the payment was approved).*

### when-authorization-fails

**Given** I approved the payment at PayPal  
**When** Magento can not authorize the payment  
**Then** I see the error message  
**And** I stay in the checkout.

*Tests: `paypal-express-buttons-test.spec.ts` (show an error and stay in the checkout when the authorization fails).*

### when-paypal-reports-a-problem

**Given** the PayPal smart buttons are shown  
**When** PayPal reports an error  
**Then** I see an error message.

*Tests: `paypal-express-buttons-test.spec.ts` (show an error when PayPal reports a problem).*

### when-payment-is-canceled-at-paypal

**Given** I started a payment with the PayPal smart buttons  
**When** I cancel the payment at PayPal  
**Then** I stay in the checkout  
**And** the PayPal buttons remain available.

*Tests: `paypal-express-buttons-test.spec.ts` (stay in the checkout when the shopper cancels at PayPal).*
