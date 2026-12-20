<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Unit\Plugin;

use LokiCheckout\Core\Step\FinalStep\Task\TaskInterface;
use LokiCheckout\Core\Step\FinalStep\TaskListing;
use LokiCheckout\PaypalExpress\Model\PendingCheckoutStorage;
use LokiCheckout\PaypalExpress\Plugin\RunCheckoutTasksPlugin;
use LokiCheckout\PaypalExpress\Step\FinalStep\Task\PayflowExpressRedirectTask;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Paypal\Model\Express\Checkout;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class RunCheckoutTasksPluginTest extends TestCase
{
    private Quote $quote;

    protected function setUp(): void
    {
        $this->quote = $this->createMock(Quote::class);
        $this->quote->method('getId')->willReturn(42);
    }

    public function testCheckoutTasksAreReplayedForAPendingLokiCheckout(): void
    {
        $calls = [];
        $redirectTask = $this->createMock(PayflowExpressRedirectTask::class);
        $redirectTask->expects($this->never())->method('beforePlaceOrder');
        $redirectTask->expects($this->never())->method('afterPlaceOrder');
        $tasks = [
            'newsletter' => $this->createTask('newsletter', $calls),
            'agreements' => $this->createTask('agreements', $calls),
            'paypalPayflowExpressRedirect' => $redirectTask,
        ];

        $storage = $this->createStorage(true);
        $storage->expects($this->once())->method('clear');

        $proceed = function ($token, $shippingMethodCode) use (&$calls) {
            $calls[] = 'place:' . $token . ':' . $shippingMethodCode;
        };

        $plugin = $this->createPlugin($tasks, $storage);
        $plugin->aroundPlace($this->createSubject(100), $proceed, 'EC-TOKEN', 'flatrate_flatrate');

        $this->assertSame([
            'newsletter:before',
            'place:EC-TOKEN:flatrate_flatrate',
            'newsletter:after:100',
            'agreements:after:100',
        ], $calls);
    }

    public function testNothingIsReplayedForOtherExpressCheckouts(): void
    {
        $calls = [];
        $storage = $this->createStorage(false);
        $storage->expects($this->never())->method('clear');

        $proceed = function () use (&$calls) {
            $calls[] = 'place';
        };

        $plugin = $this->createPlugin(['newsletter' => $this->createTask('newsletter', $calls)], $storage);
        $plugin->aroundPlace($this->createSubject(100), $proceed, 'EC-TOKEN');

        $this->assertSame(['place'], $calls);
    }

    public function testAfterTasksAreSkippedWhenNoOrderWasPlaced(): void
    {
        $calls = [];
        $storage = $this->createStorage(true);
        $storage->expects($this->never())->method('clear');

        $proceed = function () use (&$calls) {
            $calls[] = 'place';
        };

        $plugin = $this->createPlugin(['newsletter' => $this->createTask('newsletter', $calls)], $storage);
        $plugin->aroundPlace($this->createSubject(null), $proceed, 'EC-TOKEN');

        $this->assertSame(['newsletter:before', 'place'], $calls);
    }

    public function testFailingTaskIsLoggedAndDoesNotStopTheOrder(): void
    {
        $task = $this->createMock(TaskInterface::class);
        $task->method('afterPlaceOrder')->willThrowException(new RuntimeException('Boom'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with($this->stringContains('Boom'));

        $placed = false;
        $proceed = function () use (&$placed) {
            $placed = true;
        };

        $plugin = $this->createPlugin(['newsletter' => $task], $this->createStorage(true), $logger);
        $plugin->aroundPlace($this->createSubject(100), $proceed, 'EC-TOKEN');

        $this->assertTrue($placed);
    }

    /**
     * @param string[] $calls
     */
    private function createTask(string $name, array &$calls): TaskInterface
    {
        $task = $this->createMock(TaskInterface::class);
        $task->method('beforePlaceOrder')->willReturnCallback(function () use ($name, &$calls) {
            $calls[] = $name . ':before';
        });
        $task->method('afterPlaceOrder')->willReturnCallback(function (int $orderId) use ($name, &$calls) {
            $calls[] = $name . ':after:' . $orderId;
        });

        return $task;
    }

    private function createStorage(bool $isPending): PendingCheckoutStorage&MockObject
    {
        $storage = $this->createMock(PendingCheckoutStorage::class);
        $storage->method('hasQuote')->with($this->quote)->willReturn($isPending);

        return $storage;
    }

    private function createSubject(?int $orderId): Checkout
    {
        $order = null;
        if ($orderId !== null) {
            $order = $this->createMock(Order::class);
            $order->method('getId')->willReturn($orderId);
        }

        $subject = $this->createMock(Checkout::class);
        $subject->method('getOrder')->willReturn($order);

        return $subject;
    }

    /**
     * @param array<string, TaskInterface> $tasks
     */
    private function createPlugin(
        array $tasks,
        PendingCheckoutStorage $storage,
        ?LoggerInterface $logger = null
    ): RunCheckoutTasksPlugin {
        $session = $this->createMock(CheckoutSession::class);
        $session->method('getQuote')->willReturn($this->quote);

        return new RunCheckoutTasksPlugin(
            new TaskListing($tasks),
            $storage,
            $session,
            $logger ?? $this->createMock(LoggerInterface::class),
            ['newsletter']
        );
    }
}
