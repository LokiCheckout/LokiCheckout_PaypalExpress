---
status: complete
---

# Show the PayPal pay later message with the current total

**As a** customer,  
**I want to** see the PayPal pay later message for my current order total,  
**So that** I know which installment options I have.

## Acceptance Criteria

### when-paypal-express-is-selected

**Given** PayPal Express Checkout is selected  
**When** the payment methods are shown  
**Then** the PayPal message contains the grand total of my quote.

*Tests: `Test/Playwright/paypal-express-buttons-test.spec.ts` (show the pay later message), `Test/Unit/Component/PaypalExpress/PaypalMessageViewModelTest.php`.*

### when-totals-change

**Given** the PayPal message is shown  
**When** the totals change because I select another shipping method or apply a coupon code  
**Then** the message is refreshed with the new total, without re-rendering the PayPal buttons.

*Tests: `Test/Playwright/paypal-express-buttons-test.spec.ts` (refresh the pay later message when the shipping method changes). The coupon code is wired through the same component targets but has no separate test.*
