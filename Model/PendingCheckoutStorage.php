<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Model;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Paypal\Model\Express\Checkout;
use Magento\Quote\Model\Quote;

class PendingCheckoutStorage
{
    public const SESSION_KEY = 'loki_checkout_paypal_express_pending_quote_id';

    public function __construct(
        private readonly CheckoutSession $checkoutSession,
    ) {
    }

    public function set(int $quoteId): void
    {
        $this->checkoutSession->setData(self::SESSION_KEY, $quoteId);
    }

    public function has(int $quoteId): bool
    {
        return $quoteId > 0 && (int)$this->checkoutSession->getData(self::SESSION_KEY) === $quoteId;
    }

    public function hasQuote(Quote $quote): bool
    {
        if (false === $this->has((int)$quote->getId())) {
            return false;
        }

        if ($quote->getPayment()->getAdditionalInformation(Checkout::PAYMENT_INFO_BUTTON)) {
            $this->clear();
            return false;
        }

        return true;
    }

    public function clear(): void
    {
        $this->checkoutSession->unsetData(self::SESSION_KEY);
    }
}
