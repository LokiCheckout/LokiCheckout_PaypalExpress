<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Component\PaypalExpress;

use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\UrlInterface;
use Loki\Components\Component\ComponentViewModel;

class PaypalExpressViewModel extends ComponentViewModel
{
    public function __construct(
        private FormKey $formKey,
        private UrlInterface $url,
    ) {
    }

    public function getJsComponentName(): ?string
    {
        return 'LokiCheckoutPaypalExpress';
    }

    /**
     * @return array<string, mixed>
     */
    public function getJsData(): array
    {
        return [
            ...parent::getJsData(),
            'formKey' => $this->formKey->getFormKey(),
            'tokenUrl' => $this->url->getUrl('paypal/express/getTokenData'),
            'authorizeUrl' => $this->url->getUrl('paypal/express/onAuthorization'),
            'cancelUrl' => $this->url->getUrl('paypal/express/cancel'),
            'errorMessage' => (string)__(
                'PayPal could not complete the payment. Please try again or choose another payment method.'
            ),
        ];
    }
}
