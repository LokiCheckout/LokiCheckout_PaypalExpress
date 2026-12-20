<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Component\PaypalExpress;

use Loki\Components\Component\ComponentViewModel;
use LokiCheckout\Core\ViewModel\CheckoutState;

class PaypalMessageViewModel extends ComponentViewModel
{
    protected bool $skipValidation = true;

    public function __construct(
        private CheckoutState $checkoutState,
    ) {
    }

    public function getAmount(): float
    {
        return (float)$this->checkoutState->getQuote()->getGrandTotal();
    }
}
