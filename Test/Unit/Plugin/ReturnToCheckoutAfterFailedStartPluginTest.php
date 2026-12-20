<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\Plugin;

use Laminas\Http\Header\Location;
use LokiCheckout\PaypalExpress\Model\PendingCheckoutStorage;
use LokiCheckout\PaypalExpress\Plugin\ReturnToCheckoutAfterFailedStartPlugin;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\UrlInterface;
use Magento\Paypal\Controller\Express\AbstractExpress\Start;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ReturnToCheckoutAfterFailedStartPluginTest extends TestCase
{
    private const CHECKOUT_URL = 'https://example.com/checkout/';

    public function testShopperReturnsToTheLokiCheckoutWhenPaypalCanNotBeStarted(): void
    {
        $response = $this->createResponse('https://example.com/checkout/cart/');
        $response->expects($this->once())->method('setRedirect')->with(self::CHECKOUT_URL);

        $this->createPlugin(true)->afterExecute($this->createSubject($response), null);
    }

    public function testShopperReturnsToTheCartForOtherExpressCheckouts(): void
    {
        $response = $this->createResponse('https://example.com/checkout/cart/');
        $response->expects($this->never())->method('setRedirect');

        $this->createPlugin(false)->afterExecute($this->createSubject($response), null);
    }

    #[DataProvider('getOtherLocations')]
    public function testOtherRedirectsAreIgnored(string|false $location): void
    {
        $response = $this->createResponse($location);
        $response->expects($this->never())->method('setRedirect');

        $this->createPlugin(true)->afterExecute($this->createSubject($response), null);
    }

    /**
     * @return array<string, array{string|false}>
     */
    public static function getOtherLocations(): array
    {
        return [
            'paypal' => ['https://www.sandbox.paypal.com/checkoutnow?token=EC-123'],
            'no redirect' => [false],
        ];
    }

    private function createResponse(string|false $location): HttpResponse&MockObject
    {
        $header = false;
        if ($location !== false) {
            $header = (new Location())->setUri($location);
        }

        $response = $this->createMock(HttpResponse::class);
        $response->method('getHeader')->with('Location')->willReturn($header);

        return $response;
    }

    private function createSubject(HttpResponse $response): Start
    {
        $subject = $this->createMock(Start::class);
        $subject->method('getResponse')->willReturn($response);

        return $subject;
    }

    private function createPlugin(bool $isPending): ReturnToCheckoutAfterFailedStartPlugin
    {
        $quote = $this->createMock(Quote::class);
        $storage = $this->createMock(PendingCheckoutStorage::class);
        $storage->method('hasQuote')->with($quote)->willReturn($isPending);

        $session = $this->createMock(CheckoutSession::class);
        $session->method('getQuote')->willReturn($quote);

        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->with('checkout')->willReturn(self::CHECKOUT_URL);

        return new ReturnToCheckoutAfterFailedStartPlugin($storage, $session, $url);
    }
}
