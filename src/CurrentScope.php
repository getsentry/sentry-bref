<?php

declare(strict_types=1);

namespace Sentry\Bref;

use Psr\Http\Message\UriInterface;
use Sentry\DataCollection\DataCollectionPolicy;
use Sentry\DataCollection\HttpMessageType;
use Sentry\DataCollection\HttpUrlCollector;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;
use Sentry\State\Scope;
use Sentry\Tracing\PropagationContext;
use Sentry\Tracing\Span;
use Sentry\Tracing\Transaction;

/**
 * What differs between sentry/sentry 4 (hub) and 5 (isolation scope): the current span, the runtime
 * context, and the data collection options of the current client.
 *
 * @internal
 */
final class CurrentScope
{
    /**
     * With sentry/sentry 4: the hub whose scope `startContext()` pushed.
     */
    private static ?HubInterface $contextHub = null;

    public static function getSpan(): ?Span
    {
        return self::isV5() ? SentrySdk::getIsolationScope()->getSpan() : SentrySdk::getCurrentHub()->getSpan();
    }

    public static function setSpan(?Span $span): void
    {
        if (self::isV5()) {
            SentrySdk::getIsolationScope()->setSpan($span);
        } else {
            SentrySdk::getCurrentHub()->setSpan($span);
        }
    }

    public static function getTransaction(): ?Transaction
    {
        return self::isV5() ? SentrySdk::getIsolationScope()->getTransaction() : SentrySdk::getCurrentHub()->getTransaction();
    }

    /**
     * The URL of an outgoing request, `null` if the `data_collection` option does not allow collecting it.
     */
    public static function collectUrl(UriInterface|string $url): ?string
    {
        if (self::isV5()) {
            return HttpUrlCollector::collect(SentrySdk::getClient()->getOptions(), $url);
        }

        $policy = DataCollectionPolicy::fromOptions(SentrySdk::getCurrentHub()->getClient()?->getOptions());

        return HttpUrlCollector::collect($policy, HttpMessageType::outgoingRequest(), $url);
    }

    /**
     * Isolates the scope, logs and metrics of what runs until `endContext()`.
     */
    public static function startContext(): void
    {
        if (self::isV5()) {
            // A new isolation scope starts empty: the current one holds what the application set when booting
            $scope = clone SentrySdk::getIsolationScope();
            // Without this, all the invocations would be part of the same trace
            $scope->setSpan(null);
            $scope->setPropagationContext(PropagationContext::fromDefaults());
            SentrySdk::startContext($scope);

            return;
        }

        // The same hub, not a new one: the hub is often kept since the application booted
        // (Laravel's container, Monolog handlers…), the events it sends must be part of the context
        $hub = SentrySdk::getCurrentHub();
        SentrySdk::startContext($hub);
        $hub->pushScope();
        self::$contextHub = $hub;
    }

    /**
     * Also sends the logs and metrics buffered since `startContext()`.
     */
    public static function endContext(): void
    {
        $hub = self::$contextHub;
        self::$contextHub = null;
        $hub?->popScope();
        SentrySdk::endContext();
    }

    /**
     * Applies to the events of every scope (and hub with sentry/sentry 4). With sentry/sentry 5, only errors
     * and transactions have event processors: not logs, metrics and check-ins.
     *
     * @param callable(\Sentry\Event): ?\Sentry\Event $eventProcessor
     */
    public static function addGlobalEventProcessor(callable $eventProcessor): void
    {
        if (self::isV5()) {
            SentrySdk::getGlobalScope()->addEventProcessor($eventProcessor);
        } else {
            Scope::addGlobalEventProcessor($eventProcessor);
        }
    }

    private static function isV5(): bool
    {
        return method_exists(SentrySdk::class, 'getIsolationScope');
    }
}
