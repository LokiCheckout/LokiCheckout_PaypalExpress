<?php declare(strict_types=1);

namespace LokiCheckout\PaypalExpress\Test\Integration;

use LokiCheckout\Core\Step\FinalStep\TaskListing;
use LokiCheckout\PaypalExpress\Step\FinalStep\Task\PayflowExpressRedirectTask;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Paypal\Controller\Payflowexpress\Cancel;
use Magento\Paypal\Controller\Payflowexpress\Start;
use Magento\Paypal\Model\PayflowExpress\Checkout;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class RegistrationTest extends TestCase
{
    public function testFinalStepTaskIsRegistered(): void
    {
        $tasks = Bootstrap::getObjectManager()->create(TaskListing::class)->getTasks();

        $this->assertContains(PayflowExpressRedirectTask::class, array_map('get_class', $tasks));
    }

    public function testFinalStepTaskRunsAfterTheCoreTasks(): void
    {
        $taskNames = array_keys(Bootstrap::getObjectManager()->create(TaskListing::class)->getTasks());

        $position = array_search('paypalPayflowExpressRedirect', $taskNames, true);
        $this->assertIsInt($position);

        foreach (['agreements', 'saveInAddressBook', 'newsletter'] as $coreTaskName) {
            $coreTaskPosition = array_search($coreTaskName, $taskNames, true);
            $this->assertIsInt($coreTaskPosition, $coreTaskName);
            $this->assertLessThan($position, $coreTaskPosition, $coreTaskName);
        }
    }

    public function testCheckoutTasksArePluggedIntoThePayflowOrderPlacement(): void
    {
        $this->assertPluginIsRegistered(Checkout::class, 'place', 'LokiCheckout_PaypalExpress::runCheckoutTasks');
    }

    public function testPayflowCancelIsPluggedToReturnToTheCheckout(): void
    {
        $this->assertPluginIsRegistered(
            Cancel::class,
            'execute',
            'LokiCheckout_PaypalExpress::returnToCheckoutAfterCancel'
        );
    }

    public function testFailedPayflowStartIsPluggedToReturnToTheCheckout(): void
    {
        $this->assertPluginIsRegistered(
            Start::class,
            'execute',
            'LokiCheckout_PaypalExpress::returnToCheckoutAfterFailedStart'
        );
    }

    private function assertPluginIsRegistered(string $type, string $method, string $pluginName): void
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginList::class);
        $pluginNames = [];
        foreach ((array)$pluginList->getNext($type, $method) as $names) {
            $pluginNames = [...$pluginNames, ...(array)$names];
        }

        $this->assertContains($pluginName, $pluginNames);
    }
}
