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
    /**
     * The ID of the invocation context that the runtime gives to the warm-up request.
     */
    private const REQUEST_ID = 'bref-warmup';

    private static bool $isWarmUpRequest = false;
    private static bool $eventProcessorRegistered = false;

    public static function startFromEnvironment(): void
    {
        // Runs in every request: it must never break the request
        try {
            self::$isWarmUpRequest = self::isWarmUpRequest();
            if (!self::$isWarmUpRequest || self::$eventProcessorRegistered) {
                return;
            }

            // Global: applies to the events of every hub and scope
            Scope::addGlobalEventProcessor(static function (Event $event): ?Event {
                if (!self::$isWarmUpRequest) {
                    return $event;
                }
                if ($event->getType() === EventType::transaction()) {
                    return null;
                }
                $event->setTag('bref.warmup', 'true');

                return $event;
            });
            self::$eventProcessorRegistered = true;
        } catch (\Throwable $e) {
            InternalErrors::log($e);
        }
    }

    private static function isWarmUpRequest(): bool
    {
        if (($_SERVER['HTTP_X_BREF_WARMUP'] ?? null) !== '1') {
            return false;
        }

        // The header comes from the client: the invocation context, set by the runtime, says if it is the warm-up
        $json = $_SERVER['LAMBDA_INVOCATION_CONTEXT'] ?? null;
        if (!\is_string($json)) {
            return false;
        }
        $context = json_decode($json, true);

        return \is_array($context) && ($context['awsRequestId'] ?? null) === self::REQUEST_ID;
    }
}
