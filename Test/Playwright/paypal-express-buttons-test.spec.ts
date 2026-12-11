import {PaymentMethod} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import payflowExpressConfig from './config/config';

const sdkUrlPattern = /^https:\/\/www\.paypal\.com\/sdk\/js/;

const fakeSdk = `
window.paypal = {
    Buttons(options) {
        window.lokiPaypalButtonOptions = options;
        return {
            render(element) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'fake-paypal-button';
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
        await expect(page.locator('.fake-paypal-button')).toBeVisible();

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

    test('should not load the PayPal SDK when PayPal Express is disabled', async ({page, context}) => {
        const sdkRequests: string[] = [];
        context.on('request', request => {
            if (sdkUrlPattern.test(request.url())) {
                sdkRequests.push(request.url());
            }
        });

        await setupCheckout(page, context, expressConfig(0));

        await expect(page.locator('script[src^="https://www.paypal.com/sdk/js"]')).toHaveCount(0);
        expect(sdkRequests).toEqual([]);
    });
});
