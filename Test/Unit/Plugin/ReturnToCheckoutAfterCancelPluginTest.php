<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\Plugin;

use LokiCheckout\PaypalExpress\Model\PendingCheckoutStorage;
use LokiCheckout\PaypalExpress\Plugin\ReturnToCheckoutAfterCancelPlugin;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Paypal\Controller\Express\AbstractExpress\Cancel;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ReturnToCheckoutAfterCancelPluginTest extends TestCase
{
    private Quote $quote;

    protected function setUp(): void
    {
        $this->quote = $this->createMock(Quote::class);
    }

    public function testShopperReturnsToTheLokiCheckout(): void
    {
        $storage = $this->createStorage(true);
        $storage->expects($this->once())->method('clear');

        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('setPath')->with('checkout')->willReturnSelf();

        $result = $this->createPlugin($storage)->afterExecute($this->createMock(Cancel::class), $redirect);

        $this->assertSame($redirect, $result);
    }

    public function testShopperReturnsToTheCartForOtherExpressCheckouts(): void
    {
        $storage = $this->createStorage(false);
        $storage->expects($this->never())->method('clear');

        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->never())->method('setPath');

        $this->createPlugin($storage)->afterExecute($this->createMock(Cancel::class), $redirect);
    }

    public function testOtherResultsAreIgnored(): void
    {
        $raw = $this->createMock(Raw::class);

        $result = $this->createPlugin($this->createStorage(true))->afterExecute($this->createMock(Cancel::class), $raw);

        $this->assertSame($raw, $result);
    }

    private function createStorage(bool $isPending): PendingCheckoutStorage&MockObject
    {
        $storage = $this->createMock(PendingCheckoutStorage::class);
        $storage->method('hasQuote')->with($this->quote)->willReturn($isPending);

        return $storage;
    }

    private function createPlugin(PendingCheckoutStorage $storage): ReturnToCheckoutAfterCancelPlugin
    {
        $session = $this->createMock(CheckoutSession::class);
        $session->method('getQuote')->willReturn($this->quote);

        return new ReturnToCheckoutAfterCancelPlugin($storage, $session);
    }
}
