<?php

declare(strict_types=1);

namespace Sentry\Bref\Test\Symfony\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Sentry\Bref\Symfony\DependencyInjection\PublicHubPass;
use Sentry\Bref\Symfony\SymfonyBridge;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @group symfony
 */
class PublicHubPassTest extends TestCase
{
    public function testMakesTheHubOfTheSentryBundlePublic(): void
    {
        $container = new ContainerBuilder();
        $container->register(SymfonyBridge::sentryServiceId())->setPublic(false);

        (new PublicHubPass())->process($container);

        $this->assertTrue($container->getDefinition(SymfonyBridge::sentryServiceId())->isPublic());
    }

    public function testDoesNothingWithoutTheSentryBundle(): void
    {
        $container = new ContainerBuilder();

        (new PublicHubPass())->process($container);

        $this->assertFalse($container->has(SymfonyBridge::sentryServiceId()));
    }
}
