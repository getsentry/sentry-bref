<?php

declare(strict_types=1);

namespace Sentry\Bref;

use Sentry\Event;
use Sentry\EventType;
use Sentry\State\Scope;

/**
 * With `BREF_WARMUP_URI`, the PHP-FPM runtime requests a page of the application during the cold start,
 * and discards the response. That request is not a real one: its transaction is not sent (the first invocation
 * shows its duration in the `bref.warmup` span), its errors are, with the `bref.warmup` tag.
 *
 * @internal
 */
class WarmUpRequest
{
    private static bool $isWarmUpRequest = false;
    private static bool $eventProcessorRegistered = false;

    public static function startFromEnvironment(): void
    {
        // Bref removes this header from the requests of clients
        self::$isWarmUpRequest = ($_SERVER['HTTP_X_BREF_WARMUP'] ?? null) === '1';
        if (!self::$isWarmUpRequest || self::$eventProcessorRegistered) {
            return;
        }

        // Global: applies to the events of every hub and scope
        Scope::addGlobalEventProcessor(static function (Event $event): ?Event {
            if (!self::$isWarmUpRequest) {
                return $event;
            }
            // Not a request of a user: its duration is in the `bref.warmup` span of the first invocation instead
            if ($event->getType() === EventType::transaction()) {
                return null;
            }
            $event->setTag('bref.warmup', 'true');

            return $event;
        });
        self::$eventProcessorRegistered = true;
    }
}
