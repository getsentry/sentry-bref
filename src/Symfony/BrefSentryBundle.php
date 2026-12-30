<?php

declare(strict_types=1);

namespace Sentry\Bref\Symfony;

use Sentry\Bref\InternalErrors;
use Sentry\Bref\Symfony\DependencyInjection\BrefSentryExtension;
use Sentry\Bref\Symfony\DependencyInjection\PublicHubPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class BrefSentryBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new PublicHubPass());
    }

    /**
     * sentry-symfony only gives its client to the SDK when its main service is created (see
     * `SymfonyBridge::sentryServiceId()`). Its listeners create it for requests and commands, but
     * nothing does for event handlers: their errors and transactions would not be sent.
     */
    public function boot(): void
    {
        // Only on Lambda: tests can't replace a service that is already created
        if (getenv('AWS_LAMBDA_RUNTIME_API') === false) {
            return;
        }

        try {
            $serviceId = SymfonyBridge::sentryServiceId();
            if ($this->container?->has($serviceId)) {
                $this->container->get($serviceId);
            }
        } catch (\Throwable $e) {
            InternalErrors::log($e);
        }
    }

    public function getContainerExtension(): ?ExtensionInterface
    {
        return new BrefSentryExtension();
    }
}
