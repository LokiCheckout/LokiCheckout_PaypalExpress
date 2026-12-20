import {PaymentMethod, ShippingMethod} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import payflowExpressConfig from './config/config';

const sdkUrlPattern = /^https:\/\/www\.paypal\.com\/sdk\/js/;

const fakeSdk = `
window.paypal = {
    Buttons(options) {
        return {
            render(element) {
                const isFast = !!element.closest('[data-testid="paypal-express-fast-checkout"]');
                window[isFast ? 'lokiPaypalFastOptions' : 'lokiPaypalButtonOptions'] = options;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'fake-paypal-button ' + (isFast ? 'fake-fast' : 'fake-form');
                button.textContent = 'Fake PayPal';
                element.appendChild(button);
                if (options.onInit) {
                    options.onInit();
                }
            }
        };
    }
};
`;

const expressConfig = (active: number) => ({
    ...payflowExpressConfig,
    config: {
        ...payflowExpressConfig.config,
        'payment/payflow_link/active': 0,
        'payment/payflow_express/active': 0,
        'payment/payflow_express_bml/active': 0,
        'payment/paypal_express/active': active,
        'payment/paypal_express/in_context': 1,
        'paypal/general/business_account': 'merchant@example.com',
        'paypal/wpp/sandbox_flag': 1,
    },
});

test.describe('PayPal Express smart buttons', () => {
    test('should render the buttons with the configured style and post no IDs', async ({page, context}) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));

        await context.route(sdkUrlPattern, route => route.fulfill({
            status: 200,
            contentType: 'application/javascript',
            body: fakeSdk,
        }));

        await setupCheckout(page, context, expressConfig(1));

        const sdkScript = page.locator('script[src^="https://www.paypal.com/sdk/js"]');
        await expect(sdkScript).toHaveCount(1);
        expect(await sdkScript.getAttribute('src')).toContain('client-id=');

        await new PaymentMethod(page, 'paypal_express').select();
        await expect(page.locator('.fake-form')).toBeVisible();

        const buttonStyle = await page.evaluate(() => (window as any).lokiPaypalButtonOptions.style);
        expect(buttonStyle).toEqual({
            layout: 'horizontal',
            color: 'gold',
            shape: 'rect',
            label: 'paypal',
            tagline: false,
        });

        let tokenRequestBody = '';
        await page.route(/\/paypal\/express\/getTokenData/, async route => {
            tokenRequestBody = route.request().postData() || '';
            await route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({success: true, error_message: '', token: 'EC-FAKE'}),
            });
        });

        const token = await page.evaluate(() => (window as any).lokiPaypalButtonOptions.createOrder());
        expect(token).toBe('EC-FAKE');

        const params = new URLSearchParams(tokenRequestBody);
        expect(params.get('form_key')).toBeTruthy();
        expect(params.has('quote_id')).toBe(false);
        expect(params.has('customer_id')).toBe(false);

        expect(pageErrors).toEqual([]);
    });

    test('should follow the redirect URL after the payment was approved', async ({page, context}) => {
        await context.route(sdkUrlPattern, route => route.fulfill({status: 200, contentType: 'application/javascript', body: fakeSdk}));
        await setupCheckout(page, context, expressConfig(1));
        await new PaymentMethod(page, 'paypal_express').select();
        await expect(page.locator('.fake-form')).toBeVisible();

        let authorizeRequestBody = '';
        await page.route(/\/paypal\/express\/onAuthorization/, async route => {
            authorizeRequestBody = route.request().postData() || '';
            await route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({success: true, error_message: '', redirectUrl: new URL('/paypal/review-fake/', page.url()).toString()}),
            });
        });
        await page.route(/\/paypal\/review-fake\//, route => route.fulfill({status: 200, contentType: 'text/html', body: '<html><body>review</body></html>'}));

        await page.evaluate(() => (window as any).lokiPaypalButtonOptions.onApprove({orderID: 'EC-FAKE', payerID: 'PAYER', fundingSource: 'paypal'}));
        await page.waitForURL(/\/paypal\/review-fake\//);

        const params = new URLSearchParams(authorizeRequestBody);
        expect(params.get('paymentToken')).toBe('EC-FAKE');
        expect(params.get('payerId')).toBe('PAYER');
        expect(params.has('quote_id')).toBe(false);
    });

    test('should show an error and stay in the checkout when the authorization fails', async ({page, context}) => {
        await context.route(sdkUrlPattern, route => route.fulfill({status: 200, contentType: 'application/javascript', body: fakeSdk}));
        await setupCheckout(page, context, expressConfig(1));
        await new PaymentMethod(page, 'paypal_express').select();
        await expect(page.locator('.fake-form')).toBeVisible();

        await page.route(/\/paypal\/express\/onAuthorization/, route => route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify({success: false, error_message: 'Authorization failed at PayPal'}),
        }));

        const checkoutUrl = page.url();
        await page.evaluate(() => (window as any).lokiPaypalButtonOptions.onApprove({orderID: 'EC-FAKE', payerID: 'PAYER', fundingSource: 'paypal'}));

        await expect(page.getByText('Authorization failed at PayPal')).toBeVisible();
        expect(page.url()).toBe(checkoutUrl);
    });

    test('should show an error when PayPal reports a problem', async ({page, context}) => {
        await context.route(sdkUrlPattern, route => route.fulfill({status: 200, contentType: 'application/javascript', body: fakeSdk}));
        await setupCheckout(page, context, expressConfig(1));
        await new PaymentMethod(page, 'paypal_express').select();
        await expect(page.locator('.fake-form')).toBeVisible();

        await page.evaluate(() => (window as any).lokiPaypalButtonOptions.onError(new Error('sdk')));

        await expect(page.locator('.loki-messages__message-text', {hasText: 'PayPal could not complete the payment'}).first()).toBeVisible();
    });

    test('should stay in the checkout when the shopper cancels at PayPal', async ({page, context}) => {
        await context.route(sdkUrlPattern, route => route.fulfill({status: 200, contentType: 'application/javascript', body: fakeSdk}));
        await setupCheckout(page, context, expressConfig(1));
        await new PaymentMethod(page, 'paypal_express').select();
        await expect(page.locator('.fake-form')).toBeVisible();

        const cancelRequest = page.waitForRequest(/\/paypal\/express\/cancel/);
        const checkoutUrl = page.url();
        await page.evaluate(() => (window as any).lokiPaypalButtonOptions.onCancel());
        await cancelRequest;

        expect(page.url()).toBe(checkoutUrl);
        await expect(page.locator('.fake-form')).toBeVisible();
    });

    test('should render PayPal smart buttons in the fast checkout', async ({page, context}) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await context.route(sdkUrlPattern, route => route.fulfill({status: 200, contentType: 'application/javascript', body: fakeSdk}));
        await setupCheckout(page, context, expressConfig(1));

        const fastCheckoutButton = page.locator('[data-testid="paypal-express-fast-checkout"] .fake-fast');
        await expect(fastCheckoutButton).toBeVisible();
        const onApproveType = await page.evaluate(() => typeof (window as any).lokiPaypalFastOptions?.onApprove);
        expect(onApproveType).toBe('function');
        expect(pageErrors).toEqual([]);
    });

    test('should show the pay later message with the grand total of the quote', async ({page, context}) => {
        await context.route(sdkUrlPattern, route => route.fulfill({status: 200, contentType: 'application/javascript', body: fakeSdk}));
        await setupCheckout(page, context, expressConfig(1));
        await new PaymentMethod(page, 'paypal_express').select();

        const message = page.locator('[data-pp-message]');
        await expect(message).toHaveCount(1);
        expect(Number(await message.getAttribute('data-pp-amount'))).toBeGreaterThan(0);
    });

    test('should refresh the pay later message when the shipping method changes', async ({page, context}) => {
        await context.route(sdkUrlPattern, route => route.fulfill({status: 200, contentType: 'application/javascript', body: fakeSdk}));
        await setupCheckout(page, context, {
            ...expressConfig(1),
            config: {
                ...expressConfig(1).config,
                'carriers/flatrate/active': 1,
                'carriers/flatrate/price': 10,
                'carriers/freeshipping/active': 1,
                'carriers/freeshipping/free_shipping_subtotal': 0,
            },
        });
        await new ShippingMethod(page, 'flatrate_flatrate').select();
        await new PaymentMethod(page, 'paypal_express').select();

        const message = page.locator('[data-pp-message]');
        const flatrateAmount = Number(await message.getAttribute('data-pp-amount'));
        expect(flatrateAmount).toBeGreaterThan(0);

        await new ShippingMethod(page, 'freeshipping_freeshipping').select();

        await expect.poll(async () => Number(await page.locator('[data-pp-message]').getAttribute('data-pp-amount'))).toBeLessThan(flatrateAmount);
    });

    test('should not load the PayPal SDK when PayPal Express is disabled', async ({page, context}) => {
        const sdkRequests: string[] = [];
        context.on('request', request => {
            if (sdkUrlPattern.test(request.url())) {
                sdkRequests.push(request.url());
            }
        });

        await setupCheckout(page, context, expressConfig(0));

        await expect(page.locator('script[src^="https://www.paypal.com/sdk/js"]')).toHaveCount(0);
        await expect(page.locator('[data-testid="paypal-express-fast-checkout"]')).toHaveCount(0);
        expect(sdkRequests).toEqual([]);
    });
});
