<?php

declare(strict_types=1);

use Bref\Bref;
use Sentry\Bref\Bref\BrefSubscriber;
use Sentry\Bref\InternalErrors;
use Sentry\Bref\LambdaContext;
use Sentry\Bref\Version;
use Sentry\Bref\WarmUpRequest;
use Sentry\Event;
use Sentry\State\Scope;

// Composer loads this file in every process (local development, tests, CLI…): only
// subscribe in the Bref runtime, identified like Bref's bootstrap does
if (isset($_SERVER['BREF_RUNTIME']) || isset($_SERVER['RUNTIME_CLASS']) || getenv('BREF_RUNTIME') !== false) {
    Bref::events()->subscribe(new BrefSubscriber());
}

// PHP-FPM requests and the commands of the console runtime, which run inside one invocation
LambdaContext::startFromEnvironment();
WarmUpRequest::startFromEnvironment();

// The events are sent by the client of the framework's SDK (e.g. `sentry.php.laravel`): they are reported as
// sent by this SDK, which is also listed in the packages
Scope::addGlobalEventProcessor(static function (Event $event): Event {
    // An exception thrown here would drop the event
    try {
        $event->setSdkIdentifier(Version::SDK_IDENTIFIER);
        $event->setSdkVersion(Version::SDK_VERSION);
        $package = ['name' => 'composer:sentry/sentry-bref', 'version' => Version::SDK_VERSION];
        if (!in_array($package, $event->getSdkPayload()['packages'], true)) {
            $event->appendSdkPackage($package);
        }
    } catch (Throwable $e) {
        InternalErrors::log($e);
    }

    return $event;
});
