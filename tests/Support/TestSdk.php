<?php

declare(strict_types=1);

namespace Sentry\Bref\Test\Support;

use Sentry\ClientInterface;
use Sentry\NoOpClient;
use Sentry\SentrySdk;
use Sentry\State\Scope;

/**
 * Sets up the SDK and its scopes, with sentry/sentry 4 and 5.
 */
final class TestSdk
{
    public static function init(?ClientInterface $client = null): void
    {
        if (self::isV5()) {
            SentrySdk::init($client);
        } else {
            $hub = SentrySdk::init();
            if ($client !== null) {
                $hub->bindClient($client);
            }
        }
    }

    /**
     * The client that sends the events, `null` if the SDK has none.
     */
    public static function getClient(): ?ClientInterface
    {
        $client = self::isV5() ? SentrySdk::getClient() : SentrySdk::getCurrentHub()->getClient();

        return $client instanceof NoOpClient ? null : $client;
    }

    /**
     * @param callable(Scope): mixed $callback
     */
    public static function configureScope(callable $callback): void
    {
        if (self::isV5()) {
            $callback(SentrySdk::getIsolationScope());
        } else {
            SentrySdk::getCurrentHub()->configureScope($callback);
        }
    }

    public static function pushScope(): void
    {
        if (self::isV5()) {
            SentrySdk::pushIsolationScope();
        } else {
            SentrySdk::getCurrentHub()->pushScope();
        }
    }

    public static function popScope(): void
    {
        if (self::isV5()) {
            SentrySdk::popIsolationScope();
        } else {
            SentrySdk::getCurrentHub()->popScope();
        }
    }

    public static function isV5(): bool
    {
        return method_exists(SentrySdk::class, 'getIsolationScope');
    }
}
