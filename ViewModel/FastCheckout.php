<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\ViewModel;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;

class FastCheckout implements ArgumentInterface
{
    public const XML_PATH_IN_CONTEXT = 'payment/paypal_express/in_context';

    public function __construct(
        private ScopeConfigInterface $scopeConfig,
        private PaypalSdk $paypalSdk,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_IN_CONTEXT, ScopeInterface::SCOPE_STORE)
            && $this->paypalSdk->isEnabled();
    }
}
