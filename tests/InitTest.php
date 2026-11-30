<?php

declare(strict_types=1);

namespace Sentry\Bref\Test;

use Bref\Bref;
use PHPUnit\Framework\TestCase;
use Sentry\Bref\Bref\BrefSubscriber;
use Sentry\Bref\Test\Support\CapturingTransport;
use Sentry\Bref\Version;
use Sentry\Client;
use Sentry\ClientBuilder;
use Sentry\SentrySdk;

use function Sentry\captureMessage;

class InitTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['BREF_RUNTIME']);
        Bref::reset();
    }

    public function testDoesNothingOutsideTheBrefRuntime(): void
    {
        Bref::reset();

        require __DIR__ . '/../src/init.php';

        $this->assertSame([], $this->subscribers());
    }

    public function testSubscribesInTheBrefRuntime(): void
    {
        Bref::reset();
        $_SERVER['BREF_RUNTIME'] = 'Bref\FunctionRuntime\Main';

        require __DIR__ . '/../src/init.php';

        $this->assertCount(1, $this->subscribers());
        $this->assertInstanceOf(BrefSubscriber::class, $this->subscribers()[0]);
    }

    public function testListsThePackageWithTheSdkOfTheEvents(): void
    {
        $transport = new CapturingTransport();
        SentrySdk::init()->bindClient(ClientBuilder::create([
            'dsn' => 'https://public@example.com/1',
            'default_integrations' => false,
        ])->setTransport($transport)->getClient());

        try {
            captureMessage('Error');
        } finally {
            SentrySdk::init();
        }

        $sdk = $transport->errors()[0]->getSdkPayload();
        // The SDK of the framework, e.g. `sentry.php.laravel`
        $this->assertSame('sentry.php', $sdk['name']);
        $this->assertSame([
            ['name' => 'composer:sentry/sentry', 'version' => Client::SDK_VERSION],
            ['name' => 'composer:sentry/sentry-bref', 'version' => Version::SDK_VERSION],
        ], $sdk['packages']);
    }

    /**
     * @return object[]
     */
    private function subscribers(): array
    {
        $subscribers = new \ReflectionProperty(Bref::events(), 'subscribers');

        return $subscribers->getValue(Bref::events());
    }
}
