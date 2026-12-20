<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Plugin;

use LokiCheckout\PaypalExpress\Model\PendingCheckoutStorage;
use Laminas\Http\Header\HeaderInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\UrlInterface;
use Magento\Paypal\Controller\Express\AbstractExpress\Start;

class ReturnToCheckoutAfterFailedStartPlugin
{
    public function __construct(
        private readonly PendingCheckoutStorage $pendingCheckoutStorage,
        private readonly CheckoutSession $checkoutSession,
        private readonly UrlInterface $url,
    ) {
    }

    public function afterExecute(Start $subject, mixed $result): mixed
    {
        $response = $subject->getResponse();
        if (false === $response instanceof HttpResponse) {
            return $result;
        }

        $location = $response->getHeader('Location');
        if (false === $location instanceof HeaderInterface) {
            return $result;
        }

        if (false === $this->isCartUrl((string)$location->getFieldValue())) {
            return $result;
        }

        if (false === $this->pendingCheckoutStorage->hasQuote($this->checkoutSession->getQuote())) {
            return $result;
        }

        $response->setRedirect($this->url->getUrl(ReturnToCheckoutAfterCancelPlugin::CHECKOUT_PATH));

        return $result;
    }

    private function isCartUrl(string $url): bool
    {
        $path = rtrim((string)strtok($url, '?#'), '/');

        return str_ends_with($path, '/checkout/cart');
    }
}
