<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Plugin;

use LokiCheckout\PaypalExpress\Model\PendingCheckoutStorage;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Paypal\Controller\Express\AbstractExpress\Cancel;

class ReturnToCheckoutAfterCancelPlugin
{
    public const CHECKOUT_PATH = 'checkout';

    public function __construct(
        private readonly PendingCheckoutStorage $pendingCheckoutStorage,
        private readonly CheckoutSession $checkoutSession,
    ) {
    }

    public function afterExecute(Cancel $subject, mixed $result): mixed
    {
        if (false === $result instanceof Redirect) {
            return $result;
        }

        if (false === $this->pendingCheckoutStorage->hasQuote($this->checkoutSession->getQuote())) {
            return $result;
        }

        $this->pendingCheckoutStorage->clear();

        return $result->setPath(self::CHECKOUT_PATH);
    }
}
