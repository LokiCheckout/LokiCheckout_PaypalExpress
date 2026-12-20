<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\ViewModel;

use LokiCheckout\PaypalExpress\ViewModel\FastCheckout;
use LokiCheckout\PaypalExpress\ViewModel\PaypalSdk;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FastCheckoutTest extends TestCase
{
    #[DataProvider('getCases')]
    public function testIsEnabled(bool $inContext, bool $sdkEnabled, bool $expected): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            static fn (string $path): bool => $path === 'payment/paypal_express/in_context' && $inContext
        );

        $paypalSdk = $this->createStub(PaypalSdk::class);
        $paypalSdk->method('isEnabled')->willReturn($sdkEnabled);

        $this->assertSame($expected, (new FastCheckout($scopeConfig, $paypalSdk))->isEnabled());
    }

    /**
     * @return array<string, array{bool, bool, bool}>
     */
    public static function getCases(): array
    {
        return [
            'in-context and sdk' => [true, true, true],
            'classic checkout' => [false, true, false],
            'sdk disabled' => [true, false, false],
            'nothing' => [false, false, false],
        ];
    }
}
