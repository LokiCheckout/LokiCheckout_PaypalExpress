<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\Model;

use LokiCheckout\PaypalExpress\Model\PendingCheckoutStorage;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Payment;
use PHPUnit\Framework\TestCase;

class PendingCheckoutStorageTest extends TestCase
{
    public function testOnlyTheStoredQuoteIsPending(): void
    {
        $storage = new PendingCheckoutStorage($this->createSession());
        $storage->set(42);

        $this->assertTrue($storage->has(42));
        $this->assertFalse($storage->has(43));
        $this->assertFalse($storage->has(0));
    }

    public function testClearRemovesThePendingQuote(): void
    {
        $storage = new PendingCheckoutStorage($this->createSession());
        $storage->set(42);
        $storage->clear();

        $this->assertFalse($storage->has(42));
    }

    public function testQuoteSentToPaypalByTheLokiCheckoutIsPending(): void
    {
        $storage = new PendingCheckoutStorage($this->createSession());
        $storage->set(42);

        $this->assertTrue($storage->hasQuote($this->createQuote(42, null)));
        $this->assertFalse($storage->hasQuote($this->createQuote(43, null)));
    }

    public function testExpressShortcutButtonClearsThePendingQuote(): void
    {
        $storage = new PendingCheckoutStorage($this->createSession());
        $storage->set(42);

        $this->assertFalse($storage->hasQuote($this->createQuote(42, 1)));
        $this->assertFalse($storage->has(42));
    }

    private function createQuote(int $quoteId, ?int $button): Quote
    {
        $payment = $this->createMock(Payment::class);
        $payment->method('getAdditionalInformation')->with('button')->willReturn($button);

        $quote = $this->createMock(Quote::class);
        $quote->method('getId')->willReturn($quoteId);
        $quote->method('getPayment')->willReturn($payment);

        return $quote;
    }

    private function createSession(): CheckoutSession
    {
        $data = new DataObject();
        $session = $this->createMock(CheckoutSession::class);
        $session->method('__call')->willReturnCallback(
            fn (string $method, array $arguments) => $data->$method(...$arguments)
        );
        $session->method('getData')->willReturnCallback(fn (string $key) => $data->getData($key));

        return $session;
    }
}
