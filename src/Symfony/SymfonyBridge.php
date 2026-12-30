<?php

declare(strict_types=1);

namespace Sentry\Bref\Symfony;

use Bref\Bref;
use Sentry\Bref\InternalErrors;
use Sentry\SentryBundle\Sentry;
use Sentry\State\HubInterface;

/**
 * @internal
 */
class SymfonyBridge
{
    /**
     * The service of sentry-symfony that gives the client configured in Symfony to the SDK, when it
     * is created: the hub, replaced by the `Sentry` class in sentry-symfony 6.
     */
    public static function sentryServiceId(): string
    {
        return class_exists(Sentry::class) ? Sentry::class : HubInterface::class;
    }

    /**
     * With bref/symfony-bridge, Bref's container gives access to Symfony's container: it boots
     * Symfony once. Getting the Sentry service from there gives the client configured in Symfony to the SDK.
     */
    public static function bootSymfony(): void
    {
        try {
            $container = Bref::getContainer();
            $serviceId = self::sentryServiceId();
            if ($container->has($serviceId)) {
                $container->get($serviceId);
            }
        } catch (\Throwable $e) {
            InternalErrors::log($e);
        }
    }
}
