<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Paypal\Model\Config;
use Magento\Paypal\Model\ConfigFactory;
use Magento\Paypal\Model\SdkUrl;

class PaypalSdk implements ArgumentInterface
{
    public function __construct(
        private SdkUrl $sdkUrl,
        private ConfigFactory $configFactory,
    ) {
    }

    public function isEnabled(): bool
    {
        $config = $this->configFactory->create();
        $config->setMethod(Config::METHOD_WPP_EXPRESS);
        if (false === (bool)$config->isMethodAvailable(Config::METHOD_WPP_EXPRESS)) {
            return false;
        }

        $clientIdPath = (int)$config->getValue('sandbox_flag') ? 'sandbox_client_id' : 'client_id';

        return '' !== trim((string)$config->getValue($clientIdPath), " \n\r\t\v\0");
    }

    public function getSdkUrl(): string
    {
        return $this->sdkUrl->getUrl();
    }
}
