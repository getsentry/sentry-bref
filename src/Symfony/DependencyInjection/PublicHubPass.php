<?php

declare(strict_types=1);

namespace Sentry\Bref\Symfony\DependencyInjection;

use Sentry\Bref\Symfony\SymfonyBridge;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Lets the Bref runtime process get the hub of the Sentry bundle, or the `Sentry` service that
 * replaced it in sentry-symfony 6: see `SymfonyBridge`.
 *
 * @internal
 */
class PublicHubPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $serviceId = SymfonyBridge::sentryServiceId();
        if ($container->hasDefinition($serviceId)) {
            $container->getDefinition($serviceId)->setPublic(true);
        }
    }
}
