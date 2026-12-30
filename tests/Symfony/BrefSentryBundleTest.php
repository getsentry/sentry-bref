<?php

declare(strict_types=1);

namespace Sentry\Bref\Test\Symfony;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sentry\Bref\InternalErrors;
use Sentry\Bref\Symfony\BrefSentryBundle;
use Sentry\Bref\Symfony\SymfonyBridge;
use Sentry\Bref\Test\Support\TestKernel;
use Sentry\Bref\Test\Support\TestSdk;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @group symfony
 */
class BrefSentryBundleTest extends TestCase
{
    protected function setUp(): void
    {
        TestSdk::init();
        putenv('AWS_LAMBDA_RUNTIME_API=127.0.0.1:9001');
    }

    protected function tearDown(): void
    {
        TestSdk::init();
        InternalErrors::setLogger(null);
        putenv('AWS_LAMBDA_RUNTIME_API');
    }

    /**
     * @group sentry-symfony
     */
    public function testBindsTheClientOfTheSentryBundleWhenSymfonyBoots(): void
    {
        $this->bootSymfony();

        $this->assertSame('https://public@example.com/1', (string) TestSdk::getClient()?->getOptions()->getDsn());
    }

    /**
     * @group sentry-symfony
     */
    public function testBrefCanGetTheSentryServiceFromTheContainer(): void
    {
        $container = $this->bootSymfony();

        $this->assertTrue($container->has(SymfonyBridge::sentryServiceId()));
    }

    /**
     * @group sentry-symfony
     */
    public function testDoesNotBindTheClientOutsideOfLambda(): void
    {
        putenv('AWS_LAMBDA_RUNTIME_API');

        $this->bootSymfony();

        $this->assertNull(TestSdk::getClient());
    }

    public function testBootsWithoutTheSentryBundle(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        InternalErrors::setLogger($logger);

        $this->bootBundle(new Container());

        $this->assertNull(TestSdk::getClient());
    }

    public function testAFailureToCreateTheClientDoesNotBreakTheApplication(): void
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
     * A Symfony application with sentry-symfony.
     */
    private function bootSymfony(): ContainerInterface
    {
        $kernel = new TestKernel();
        try {
            $kernel->boot();

            return $kernel->getContainer();
        } finally {
            (new Filesystem())->remove($kernel->getProjectDir());
        }
    }

    private function bootBundle(Container $container): void
    {
        $bundle = new BrefSentryBundle();
        $bundle->setContainer($container);
        $bundle->boot();
    }
}
