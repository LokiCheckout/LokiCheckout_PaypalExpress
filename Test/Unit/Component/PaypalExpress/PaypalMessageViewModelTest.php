<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\Component\PaypalExpress;

use LokiCheckout\Core\ViewModel\CheckoutState;
use LokiCheckout\PaypalExpress\Component\PaypalExpress\PaypalMessageViewModel;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

class PaypalMessageViewModelTest extends TestCase
{
    public function testAmountIsTheGrandTotalOfTheQuote(): void
    {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->addMethods(['getGrandTotal'])
            ->getMock();
        $quote->method('getGrandTotal')->willReturn('123.45');

        $checkoutState = $this->createStub(CheckoutState::class);
        $checkoutState->method('getQuote')->willReturn($quote);

        $this->assertSame(123.45, (new PaypalMessageViewModel($checkoutState))->getAmount());
    }
}
