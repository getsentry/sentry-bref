<?php

declare(strict_types=1);

namespace Sentry\Bref\Test;

use PHPUnit\Framework\TestCase;
use Sentry\Bref\Test\Support\CapturingTransport;
use Sentry\Bref\WarmUpRequest;
use Sentry\ClientBuilder;
use Sentry\SentrySdk;
use Sentry\Tracing\TransactionContext;

use function Sentry\captureMessage;
use function Sentry\startTransaction;

class WarmUpRequestTest extends TestCase
{
    private CapturingTransport $transport;
    /**
     * @var array<string, mixed>
     */
    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->transport = new CapturingTransport();
        SentrySdk::init()->bindClient(ClientBuilder::create([
            'dsn' => 'https://public@example.com/1',
            'traces_sample_rate' => 1.0,
            'default_integrations' => false,
        ])->setTransport($this->transport)->getClient());
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        WarmUpRequest::startFromEnvironment();
        SentrySdk::init();
    }

    public function testDropsTheTransactionOfTheWarmUpRequestButReportsItsErrors(): void
    {
        $_SERVER['HTTP_X_BREF_WARMUP'] = '1';
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = $this->invocationContext('bref-warmup');

        WarmUpRequest::startFromEnvironment();
        $this->sendTransactionAndError();

        $this->assertSame([], $this->transport->transactions());
        $errors = $this->transport->errors();
        $this->assertCount(1, $errors);
        $this->assertSame('true', $errors[0]->getTags()['bref.warmup']);
    }

    public function testReportsTheRequestsOfInvocations(): void
    {
        // Sent by a client: only the runtime sets the invocation context
        $_SERVER['HTTP_X_BREF_WARMUP'] = '1';
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = $this->invocationContext('8f4c9e3a-3b5e-4a8e-9a43-2c4f1f0f3d4b');

        WarmUpRequest::startFromEnvironment();
        $this->sendTransactionAndError();

        $this->assertCount(1, $this->transport->transactions());
        $errors = $this->transport->errors();
        $this->assertCount(1, $errors);
        $this->assertArrayNotHasKey('bref.warmup', $errors[0]->getTags());
    }

    private function sendTransactionAndError(): void
    {
        $transactionContext = new TransactionContext();
        $transactionContext->setName('GET /login');
        $transaction = startTransaction($transactionContext);
        SentrySdk::getCurrentHub()->setSpan($transaction);
        captureMessage('Error');
        $transaction->finish();
    }

    private function invocationContext(string $requestId): string
    {
        return json_encode([
            'awsRequestId' => $requestId,
            'deadlineMs' => (time() + 2) * 1000,
            'invokedFunctionArn' => '',
            'traceId' => '',
        ], \JSON_THROW_ON_ERROR);
    }
}
