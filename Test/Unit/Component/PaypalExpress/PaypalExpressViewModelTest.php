<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\Component\PaypalExpress;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Messages\LocalMessageRegistry;
use Loki\Components\Util\JsPropertyResolver;
use LokiCheckout\Core\ViewModel\CheckoutState;
use LokiCheckout\PaypalExpress\Component\PaypalExpress\PaypalExpressViewModel;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\TestCase;

class PaypalExpressViewModelTest extends TestCase
{
    public function testJsDataContainsUrlsAndFormKeyButNoIds(): void
    {
        $jsData = $this->createViewModel(['buttonStyle' => ['color' => 'gold']])->getJsData();

        $this->assertSame('form-key', $jsData['formKey']);
        $this->assertSame('https://example.test/paypal/express/getTokenData', $jsData['tokenUrl']);
        $this->assertSame('https://example.test/paypal/express/onAuthorization', $jsData['authorizeUrl']);
        $this->assertSame('https://example.test/paypal/express/cancel', $jsData['cancelUrl']);
        $this->assertSame(['color' => 'gold'], $jsData['buttonStyle']);
        $this->assertArrayNotHasKey('quoteId', $jsData);
        $this->assertArrayNotHasKey('customerId', $jsData);
    }

    public function testJsComponentName(): void
    {
        $this->assertSame('LokiCheckoutPaypalExpress', $this->createViewModel()->getJsComponentName());
    }

    /**
     * @param array<string, mixed> $blockJsData
     */
    private function createViewModel(array $blockJsData = []): PaypalExpressViewModel
    {
        $formKey = $this->createStub(FormKey::class);
        $formKey->method('getFormKey')->willReturn('form-key');

        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (string $route): string => 'https://example.test/' . $route
        );

        $messageRegistry = $this->createStub(LocalMessageRegistry::class);
        $messageRegistry->method('getMessages')->willReturn([]);

        $component = $this->createStub(ComponentInterface::class);
        $component->method('hasRepository')->willReturn(false);
        $component->method('isAjax')->willReturn(false);
        $component->method('getLocalMessageRegistry')->willReturn($messageRegistry);
        $component->method('getJsPropertyResolver')->willReturn(new JsPropertyResolver());

        $block = $this->getMockBuilder(Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $block->setData('js_data', $blockJsData);

        $viewModel = new PaypalExpressViewModel($this->createStub(CheckoutState::class), $formKey, $url);
        $viewModel->setComponent($component);
        $viewModel->setBlock($block);

        return $viewModel;
    }
}
