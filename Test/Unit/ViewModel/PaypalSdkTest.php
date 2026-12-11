<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\ViewModel;

use LokiCheckout\PaypalExpress\ViewModel\PaypalSdk;
use Magento\Paypal\Model\Config;
use Magento\Paypal\Model\ConfigFactory;
use Magento\Paypal\Model\SdkUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PaypalSdkTest extends TestCase
{
    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('getEnabledCases')]
    public function testIsEnabled(bool $isAvailable, array $values, bool $expected): void
    {
        $config = $this->createMock(Config::class);
        $config->method('setMethod')->willReturnSelf();
        $config->method('isMethodAvailable')->with(Config::METHOD_WPP_EXPRESS)->willReturn($isAvailable);
        $config->method('getValue')->willReturnCallback(
            static fn (string $key): mixed => $values[$key] ?? null
        );

        $configFactory = $this->createMock(ConfigFactory::class);
        $configFactory->method('create')->willReturn($config);

        $paypalSdk = new PaypalSdk($this->createStub(SdkUrl::class), $configFactory);

        $this->assertSame($expected, $paypalSdk->isEnabled());
    }

    /**
     * @return array<string, array{bool, array<string, mixed>, bool}>
     */
    public static function getEnabledCases(): array
    {
        return [
            'not available' => [false, ['client_id' => 'abc'], false],
            'live client id' => [true, ['sandbox_flag' => '0', 'client_id' => 'abc'], true],
            'empty live client id' => [true, ['sandbox_flag' => '0', 'client_id' => ' '], false],
            'sandbox client id' => [true, ['sandbox_flag' => '1', 'sandbox_client_id' => 'abc'], true],
            'sandbox without client id' => [true, ['sandbox_flag' => '1', 'client_id' => 'abc'], false],
        ];
    }

    public function testGetSdkUrl(): void
    {
        $sdkUrl = $this->createStub(SdkUrl::class);
        $sdkUrl->method('getUrl')->willReturn('https://www.paypal.com/sdk/js?client-id=abc');

        $paypalSdk = new PaypalSdk($sdkUrl, $this->createStub(ConfigFactory::class));

        $this->assertSame('https://www.paypal.com/sdk/js?client-id=abc', $paypalSdk->getSdkUrl());
    }
}
