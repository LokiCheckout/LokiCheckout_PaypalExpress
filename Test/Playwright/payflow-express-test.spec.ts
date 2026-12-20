import {PaymentMethod, PlaceOrderButton, SuccessPage} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import type {Page} from '@playwright/test';
import payflowExpressConfig from './config/config';

const startRoutes = [
    {code: 'payflow_express', path: /\/paypal\/payflowexpress\/start\/?$/},
    {code: 'payflow_express_bml', path: /\/paypal\/payflowbml\/start\/?$/},
];

const checkoutPath = /\/checkout\/?$/;
const cartPath = /\/checkout\/cart\/?$/;

const startPayflowExpressAndReturn = async (page: Page) => {
    await new PaymentMethod(page, 'payflow_express').select();

    const startResponse = page.waitForResponse(response => /\/paypal\/payflowexpress\/start\/?$/.test(new URL(response.url()).pathname), {timeout: 30000});
    const checkoutResponse = page.waitForResponse(
        response => response.request().isNavigationRequest() && checkoutPath.test(new URL(response.url()).pathname),
        {timeout: 30000}
    );
    await new PlaceOrderButton(page).click(false);
    await startResponse;
    await checkoutResponse;
    await page.waitForLoadState('load');
};

const goToCancelRoute = async (page: Page) => {
    await page.goto(new URL('/paypal/payflowexpress/cancel/', page.url()).toString()).catch(() => null);
    await page.waitForURL(url => checkoutPath.test(url.pathname) || cartPath.test(url.pathname), {timeout: 30000});
    await page.waitForLoadState('load');
};

test.describe('PayPal Express Checkout Payflow Edition', () => {
    for (const {code, path} of startRoutes) {
        test(`should leave the checkout for ${code} before an order is placed`, async ({page, context}) => {
            await setupCheckout(page, context, payflowExpressConfig);

            await new PaymentMethod(page, code).select();
            await expect(page.locator(`input[name="payment_method"][value="${code}"]`)).toBeChecked();

            const startRequest = page.waitForRequest(request => path.test(new URL(request.url()).pathname), {timeout: 30000});
            await new PlaceOrderButton(page).click(false);
            const request = await startRequest;
            expect(request.method()).toBe('GET');

            await new SuccessPage(page).expectNotToBeLoaded();

            const sectionResponse = await page.request.get(new URL('/customer/section/load/?sections=cart&force_new_section_timestamp=true', page.url()).toString());
            const sections = await sectionResponse.json();
            expect(sections.cart.summary_count).toBeGreaterThan(0);
        });
    }

    test('should return to the checkout when PayPal can not be started', async ({page, context}) => {
        await setupCheckout(page, context, payflowExpressConfig);
        await startPayflowExpressAndReturn(page);

        expect(new URL(page.url()).pathname).toMatch(checkoutPath);
    });

    test('should return to the checkout when the shopper cancels at PayPal', async ({page, context}) => {
        await setupCheckout(page, context, payflowExpressConfig);
        await startPayflowExpressAndReturn(page);

        await goToCancelRoute(page);
        expect(new URL(page.url()).pathname).toMatch(checkoutPath);
    });

    test('should return to the cart when the shopper cancels without coming from the checkout', async ({page, context}) => {
        await setupCheckout(page, context, payflowExpressConfig);

        await goToCancelRoute(page);
        expect(new URL(page.url()).pathname).toMatch(cartPath);
    });
});
