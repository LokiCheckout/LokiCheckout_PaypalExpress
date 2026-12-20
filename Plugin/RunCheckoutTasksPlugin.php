<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Plugin;

use LokiCheckout\Core\Step\FinalStep\Task\TaskInterface;
use LokiCheckout\Core\Step\FinalStep\TaskListing;
use LokiCheckout\PaypalExpress\Model\PendingCheckoutStorage;
use LokiCheckout\PaypalExpress\Step\FinalStep\Task\PayflowExpressRedirectTask;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Paypal\Model\Express\Checkout;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Throwable;

class RunCheckoutTasksPlugin
{
    /**
     * @param string[] $replayedTasks
     */
    public function __construct(
        private readonly TaskListing $taskListing,
        private readonly PendingCheckoutStorage $pendingCheckoutStorage,
        private readonly CheckoutSession $checkoutSession,
        private readonly LoggerInterface $logger,
        private readonly array $replayedTasks = [],
    ) {
    }

    public function aroundPlace(
        Checkout $subject,
        callable $proceed,
        mixed $token,
        mixed $shippingMethodCode = null
    ): mixed {
        $quote = $this->checkoutSession->getQuote();
        if (false === $this->pendingCheckoutStorage->hasQuote($quote)) {
            return $proceed($token, $shippingMethodCode);
        }

        $tasks = $this->getTasks();
        foreach ($tasks as $taskName => $task) {
            if (in_array($taskName, $this->replayedTasks, true)) {
                $this->runTask((string)$taskName, fn () => $task->beforePlaceOrder($quote));
            }
        }

        $result = $proceed($token, $shippingMethodCode);

        /** @var Order|null $order */
        $order = $subject->getOrder();
        $orderId = $order ? (int)$order->getId() : 0;
        if ($orderId < 1) {
            return $result;
        }

        $this->pendingCheckoutStorage->clear();
        foreach ($tasks as $taskName => $task) {
            $this->runTask((string)$taskName, fn () => $task->afterPlaceOrder($orderId));
        }

        return $result;
    }

    /**
     * @return TaskInterface[]
     */
    private function getTasks(): array
    {
        return array_filter(
            $this->taskListing->getTasks(),
            fn (TaskInterface $task) => false === $task instanceof PayflowExpressRedirectTask
        );
    }

    private function runTask(string $taskName, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            $this->logger->error(
                sprintf('Loki Checkout task "%s" failed after PayPal: %s', $taskName, $exception->getMessage()),
                ['exception' => $exception]
            );
        }
    }
}
