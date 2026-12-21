<?php

declare(strict_types=1);

namespace Sentry\Bref\Test\Symfony;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sentry\Bref\InternalErrors;
use Sentry\Bref\Symfony\BrefSentryBundle;
use Sentry\ClientBuilder;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;
use Symfony\Component\DependencyInjection\Container;

/**
 * @group symfony
 */
class BrefSentryBundleTest extends TestCase
{
    protected function setUp(): void
    {
        SentrySdk::init();
        putenv('AWS_LAMBDA_RUNTIME_API=127.0.0.1:9001');
    }

    protected function tearDown(): void
    {
        SentrySdk::init();
        InternalErrors::setLogger(null);
        putenv('AWS_LAMBDA_RUNTIME_API');
    }

    public function testBindsTheClientOfTheSentryBundleWhenSymfonyBoots(): void
    {
        $this->bootBundle($this->createContainerWithHub());

        $this->assertNotNull(SentrySdk::getCurrentHub()->getClient());
    }

    public function testDoesNotCreateTheHubOutsideOfLambda(): void
    {
        putenv('AWS_LAMBDA_RUNTIME_API');

        $this->bootBundle($this->createContainerWithHub());

        $this->assertNull(SentrySdk::getCurrentHub()->getClient());
    }

    public function testBootsWithoutTheSentryBundle(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        InternalErrors::setLogger($logger);

        $this->bootBundle(new Container());

        $this->assertNull(SentrySdk::getCurrentHub()->getClient());
    }

    public function testAFailureToCreateTheHubDoesNotBreakTheApplication(): void
    {
        $container = $this->createMock(Container::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willThrowException(new \RuntimeException('Invalid DSN'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with('Sentry Bref integration error: Invalid DSN');
        InternalErrors::setLogger($logger);

        $this->bootBundle($container);
    }

    /**
     * Like sentry-symfony: the client is only bound to the SDK when the hub service is created.
     */
    private function createContainerWithHub(): Container
    {
        $container = $this->createMock(Container::class);
        $container->method('has')->with(HubInterface::class)->willReturn(true);
        $container->method('get')->with(HubInterface::class)->willReturnCallback(static function () {
            SentrySdk::getCurrentHub()->bindClient(ClientBuilder::create()->getClient());

            return SentrySdk::getCurrentHub();
        });

        return $container;
    }

    private function bootBundle(Container $container): void
    {
        $bundle = new BrefSentryBundle();
        $bundle->setContainer($container);
        $bundle->boot();
    }
}
