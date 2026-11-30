<?php

declare(strict_types=1);

use Bref\Bref;
use Sentry\Bref\Bref\BrefSubscriber;
use Sentry\Bref\InternalErrors;
use Sentry\Bref\LambdaContext;
use Sentry\Bref\Version;
use Sentry\Event;
use Sentry\State\Scope;

// Composer loads this file in every process (local development, tests, CLI…): only
// subscribe in the Bref runtime, identified like Bref's bootstrap does
if (isset($_SERVER['BREF_RUNTIME']) || isset($_SERVER['RUNTIME_CLASS']) || getenv('BREF_RUNTIME') !== false) {
    Bref::events()->subscribe(new BrefSubscriber());
}

// PHP-FPM requests and the commands of the console runtime, which run inside one invocation
LambdaContext::startFromEnvironment();

// The events are sent by the SDK of the framework (e.g. `sentry.php.laravel`): this package is listed with it
Scope::addGlobalEventProcessor(static function (Event $event): Event {
    // An exception thrown here would drop the event
    try {
        $package = ['name' => 'composer:sentry/sentry-bref', 'version' => Version::SDK_VERSION];
        if (!in_array($package, $event->getSdkPayload()['packages'], true)) {
            $event->appendSdkPackage($package);
        }
    } catch (Throwable $e) {
        InternalErrors::log($e);
    }

    return $event;
});
