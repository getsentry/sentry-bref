<?php

declare(strict_types=1);

namespace Sentry\Bref\Test\AwsSdk;

use Aws\AwsClient;
use Aws\CommandInterface;
use Aws\DynamoDb\DynamoDbClient;
use Aws\MockHandler;
use Aws\Result;
use Aws\S3\S3Client;
use Aws\SecretsManager\SecretsManagerClient;
use Aws\Sns\SnsClient;
use Aws\Sqs\Exception\SqsException;
use Aws\Sqs\SqsClient;
use GuzzleHttp\Promise\Utils;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Sentry\Breadcrumb;
use Sentry\Bref\AwsSdk\AwsSdkTracer;
use Sentry\Bref\CurrentScope;
use Sentry\Bref\InternalErrors;
use Sentry\Bref\Test\Support\CapturingTransport;
use Sentry\Bref\Test\Support\TestSdk;
use Sentry\ClientBuilder;
use Sentry\Tracing\Span;
use Sentry\Tracing\SpanStatus;
use Sentry\Tracing\Transaction;
use Sentry\Tracing\TransactionContext;

use function Sentry\captureException;
use function Sentry\captureMessage;
use function Sentry\startTransaction;

class AwsSdkTracerTest extends TestCase
{
    private const QUEUE_URL = 'https://sqs.eu-west-1.amazonaws.com/123456789012/queue';

    public function testTracesAwsSdkCallsAsChildSpans(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient(static fn () => new Result([
            'QueueUrls' => [self::QUEUE_URL],
            '@metadata' => ['headers' => ['x-amzn-requestid' => 'f5c1b5c0-request-id']],
        ]));
        AwsSdkTracer::trace($client);
        $client->listQueues();

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        $this->assertSame('http.client', $spans[0]->getOp());
        $this->assertSame('auto.http.aws_sdk', $spans[0]->getOrigin());
        $this->assertSame('SQS.ListQueues', $spans[0]->getDescription());
        $this->assertSame([
            'rpc.system.name' => 'aws-api',
            'rpc.service' => 'SQS',
            'rpc.method' => 'ListQueues',
            'cloud.region' => 'eu-west-1',
            'http.request.method' => 'POST',
            'server.address' => 'sqs.eu-west-1.amazonaws.com',
            'url.domain' => 'sqs.eu-west-1.amazonaws.com',
            // Collected by default since sentry/sentry 5
            ...(TestSdk::isV5() ? ['url.full' => 'https://sqs.eu-west-1.amazonaws.com/'] : []),
            'http.response.status_code' => 200,
            'aws.request_id' => 'f5c1b5c0-request-id',
        ], $spans[0]->getData());
    }

    public function testTracesAClientOnlyOnce(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient(static fn () => new Result(['QueueUrls' => [self::QUEUE_URL]]));
        // e.g. by the application and by this package
        AwsSdkTracer::trace($client);
        AwsSdkTracer::trace($client);
        $client->listQueues();

        $this->assertCount(1, $this->childSpans($transaction));
    }

    public function testRemovesSpacesFromTheServiceInTheOperation(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = new SecretsManagerClient([
            'region' => 'eu-west-1',
            'credentials' => false,
            'handler' => new MockHandler([new Result([])]),
        ]);
        AwsSdkTracer::trace($client);
        $client->getSecretValue(['SecretId' => 'my-secret']);

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        $this->assertSame('SecretsManager.GetSecretValue', $spans[0]->getDescription());
        $this->assertSame('Secrets Manager', $spans[0]->getData()['rpc.service']);
        $this->assertEquals(SpanStatus::ok(), $spans[0]->getStatus());
        $this->assertNotNull($spans[0]->getEndTimestamp());
        // The current span is restored after the call
        $this->assertSame($transaction, CurrentScope::getSpan());
    }

    public function testDoesNotTraceWithoutACurrentSpan(): void
    {
        TestSdk::init();

        $client = $this->createSqsClient(static fn () => new Result(['QueueUrls' => [self::QUEUE_URL]]));
        AwsSdkTracer::trace($client);
        $result = $client->listQueues();

        $this->assertSame([self::QUEUE_URL], $result->get('QueueUrls'));
        $this->assertNull(CurrentScope::getSpan());
    }

    public function testFinishesTheSpanWhenTheCallFails(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient(static fn (CommandInterface $command) => new SqsException('Access denied', $command));
        AwsSdkTracer::trace($client);
        try {
            $client->listQueues();
            $this->fail('The AWS SDK exception should be thrown');
        } catch (SqsException $e) {
            $this->assertSame('Access denied', $e->getMessage());
        }

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        $this->assertNotNull($spans[0]->getEndTimestamp());
        // The current span is restored after the call
        $this->assertSame($transaction, CurrentScope::getSpan());
    }

    public function testFinishesTheSpanWhenCommandValidationThrows(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient();
        AwsSdkTracer::trace($client);
        try {
            $client->sendMessage(['QueueUrl' => self::QUEUE_URL]);
            $this->fail('The AWS SDK validation exception should be thrown');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('MessageBody', $e->getMessage());
        }

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        $this->assertSame('SQS.SendMessage', $spans[0]->getDescription());
        $this->assertNotNull($spans[0]->getEndTimestamp());
        $this->assertEquals(SpanStatus::internalError(), $spans[0]->getStatus());
    }

    public function testFailedCallsAreMarkedAsErrors(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient(static fn (CommandInterface $command) => new SqsException('Access denied', $command));
        AwsSdkTracer::trace($client);
        try {
            $client->listQueues();
        } catch (SqsException) {
        }

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        $this->assertNotNull($spans[0]->getStatus());
        $this->assertNotEquals(SpanStatus::ok(), $spans[0]->getStatus());
    }

    /**
     * @param class-string<AwsClient> $clientClass
     * @param array<string, mixed>    $params
     * @param array<string, mixed>    $result
     * @param array<string, mixed>    $expectedData
     *
     * @dataProvider provideAwsResources
     */
    public function testRecordsTheAwsResource(string $clientClass, string $operation, array $params, array $result, array $expectedData): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = new $clientClass([
            'region' => 'eu-west-1',
            'version' => 'latest',
            'credentials' => false,
            'handler' => new MockHandler([new Result($result)]),
        ]);
        AwsSdkTracer::trace($client);
        $client->execute($client->getCommand($operation, $params));

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        foreach ($expectedData as $key => $value) {
            $this->assertSame($value, $spans[0]->getData()[$key] ?? null, $key);
        }
    }

    /**
     * @return iterable<string, array{class-string<AwsClient>, string, array<string, mixed>, array<string, mixed>, array<string, mixed>}>
     */
    public static function provideAwsResources(): iterable
    {
        yield 'SQS queue' => [SqsClient::class, 'SendMessage', ['QueueUrl' => self::QUEUE_URL, 'MessageBody' => 'hello'], [], [
            'aws.sqs.queue.url' => self::QUEUE_URL,
        ]];
        yield 'SNS topic' => [SnsClient::class, 'Publish', ['TopicArn' => 'arn:aws:sns:eu-west-1:123456789012:topic', 'Message' => 'hello'], [], [
            'aws.sns.topic.arn' => 'arn:aws:sns:eu-west-1:123456789012:topic',
        ]];
        yield 'DynamoDB table' => [DynamoDbClient::class, 'GetItem', ['TableName' => 'users', 'Key' => ['id' => ['S' => '1']]], [], [
            'aws.dynamodb.table_names' => ['users'],
        ]];
        yield 'DynamoDB batch' => [DynamoDbClient::class, 'BatchGetItem', ['RequestItems' => [
            'users' => ['Keys' => [['id' => ['S' => '1']]]],
            'posts' => ['Keys' => [['id' => ['S' => '1']]]],
        ]], [], [
            'aws.dynamodb.table_names' => ['users', 'posts'],
        ]];
        yield 'S3 bucket' => [S3Client::class, 'GetObject', ['Bucket' => 'my-bucket', 'Key' => 'file.txt'], [], [
            'aws.s3.bucket' => 'my-bucket',
        ]];
        yield 'Secrets Manager secret' => [SecretsManagerClient::class, 'GetSecretValue', ['SecretId' => 'my-secret'], [
            'ARN' => 'arn:aws:secretsmanager:eu-west-1:123456789012:secret:my-secret-AbCdEf',
        ], [
            'aws.secretsmanager.secret.arn' => 'arn:aws:secretsmanager:eu-west-1:123456789012:secret:my-secret-AbCdEf',
        ]];
    }

    public function testRecordsTheFullUrlWhenDataCollectionAllowsIt(): void
    {
        // Any `data_collection` value opts into the SDK's data collection rules
        TestSdk::init(ClientBuilder::create(['data_collection' => []])->getClient());
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient(static fn () => new Result(['QueueUrls' => [self::QUEUE_URL]]));
        AwsSdkTracer::trace($client);
        $client->listQueues();

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        $this->assertSame('https://sqs.eu-west-1.amazonaws.com/', $spans[0]->getData()['url.full']);
    }

    public function testRecordsTheResponseOfFailedCalls(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient(static fn (CommandInterface $command) => new SqsException('Access denied', $command, [
            'request' => new Request('POST', 'https://sqs.eu-west-1.amazonaws.com/'),
            'response' => new Response(403, ['x-amz-id-2' => 'extended-request-id']),
            'request_id' => 'f5c1b5c0-request-id',
        ]));
        AwsSdkTracer::trace($client);
        try {
            $client->listQueues();
        } catch (SqsException) {
        }

        $spans = $this->childSpans($transaction);
        $this->assertCount(1, $spans);
        $this->assertEquals(SpanStatus::permissionDenied(), $spans[0]->getStatus());
        $this->assertSame('sqs.eu-west-1.amazonaws.com', $spans[0]->getData()['server.address']);
        $this->assertSame(403, $spans[0]->getData()['http.response.status_code']);
        $this->assertSame('f5c1b5c0-request-id', $spans[0]->getData()['aws.request_id']);
        $this->assertSame('extended-request-id', $spans[0]->getData()['aws.extended_request_id']);
    }

    public function testIgnoresPresignedRequests(): void
    {
        $transport = $this->initSdkWithTransport(['traces_sample_rate' => 1.0]);
        $transaction = startTransaction(new TransactionContext());
        CurrentScope::setSpan($transaction);

        $client = new S3Client([
            'region' => 'eu-west-1',
            'credentials' => ['key' => 'key', 'secret' => 'secret'],
            'handler' => new MockHandler(),
        ]);
        AwsSdkTracer::trace($client);
        // What `temporaryUrl()` of Laravel's S3 disks does: no call to AWS
        $command = $client->getCommand('GetObject', ['Bucket' => 'my-bucket', 'Key' => 'file.txt']);
        $client->createPresignedRequest($command, '+10 minutes');
        captureMessage('Something went wrong');
        $transaction->finish();

        $this->assertSame([], $transport->events[0]->getBreadcrumbs());
        $this->assertSame([], $transport->transactions()[0]->getSpans());
    }

    public function testRecordsABreadcrumbForEachCall(): void
    {
        // Without tracing: breadcrumbs are useful for errors too
        $transport = $this->initSdkWithTransport();

        $client = $this->createSqsClient(static fn () => new Result([
            '@metadata' => ['headers' => ['x-amzn-requestid' => 'f5c1b5c0-request-id']],
        ]));
        AwsSdkTracer::trace($client);
        $client->sendMessage(['QueueUrl' => self::QUEUE_URL, 'MessageBody' => 'hello']);
        captureMessage('Something went wrong');

        $breadcrumbs = $transport->events[0]->getBreadcrumbs();
        $this->assertCount(1, $breadcrumbs);
        $this->assertSame(Breadcrumb::TYPE_HTTP, $breadcrumbs[0]->getType());
        $this->assertSame('http', $breadcrumbs[0]->getCategory());
        $this->assertSame(Breadcrumb::LEVEL_INFO, $breadcrumbs[0]->getLevel());
        $this->assertSame('SQS.SendMessage', $breadcrumbs[0]->getMessage());
        $this->assertSame([
            'url' => 'https://sqs.eu-west-1.amazonaws.com/',
            'method' => 'POST',
            'status_code' => 200,
            'aws.request_id' => 'f5c1b5c0-request-id',
            'aws.sqs.queue.url' => self::QUEUE_URL,
        ], $breadcrumbs[0]->getMetadata());
    }

    public function testRecordsABreadcrumbForFailedCalls(): void
    {
        $transport = $this->initSdkWithTransport();

        $client = $this->createSqsClient(static fn (CommandInterface $command) => new SqsException('Access denied', $command, [
            'request' => new Request('POST', 'https://sqs.eu-west-1.amazonaws.com/'),
            'response' => new Response(403),
            'request_id' => 'f5c1b5c0-request-id',
        ]));
        AwsSdkTracer::trace($client);
        try {
            $client->listQueues();
        } catch (SqsException $e) {
            captureException($e);
        }

        $breadcrumbs = $transport->events[0]->getBreadcrumbs();
        $this->assertCount(1, $breadcrumbs);
        $this->assertSame(Breadcrumb::LEVEL_WARNING, $breadcrumbs[0]->getLevel());
        $this->assertSame('SQS.ListQueues', $breadcrumbs[0]->getMessage());
        $this->assertSame(403, $breadcrumbs[0]->getMetadata()['status_code']);
        $this->assertSame('f5c1b5c0-request-id', $breadcrumbs[0]->getMetadata()['aws.request_id']);
    }

    public function testNeverBreaksTheAwsCall(): void
    {
        $parent = $this->createMock(Span::class);
        $parent->method('startChild')->willThrowException(new \RuntimeException('Sentry is broken'));
        TestSdk::init();
        CurrentScope::setSpan($parent);
        InternalErrors::setLogger(new NullLogger());

        try {
            $client = $this->createSqsClient(static fn () => new Result(['QueueUrls' => [self::QUEUE_URL]]));
            AwsSdkTracer::trace($client);
            $result = $client->listQueues();
        } finally {
            InternalErrors::setLogger(null);
            TestSdk::init();
        }

        $this->assertSame([self::QUEUE_URL], $result->get('QueueUrls'));
    }

    public function testConcurrentCallsAreSiblingSpans(): void
    {
        TestSdk::init();
        $transaction = new Transaction(new TransactionContext());
        $transaction->initSpanRecorder();
        CurrentScope::setSpan($transaction);

        $client = $this->createSqsClient(
            static fn () => new Result(['QueueUrls' => [self::QUEUE_URL]]),
            static fn () => new Result(['QueueUrl' => self::QUEUE_URL]),
        );
        AwsSdkTracer::trace($client);
        Utils::all([
            $client->listQueuesAsync(),
            $client->getQueueUrlAsync(['QueueName' => 'queue']),
        ])->wait();

        $spans = $this->childSpans($transaction);
        $this->assertCount(2, $spans);
        $this->assertEquals($transaction->getSpanId(), $spans[0]->getParentSpanId());
        $this->assertEquals($transaction->getSpanId(), $spans[1]->getParentSpanId());
        // The current span is restored after the calls
        $this->assertSame($transaction, CurrentScope::getSpan());
    }

    /**
     * @param array<string, mixed> $options
     */
    private function initSdkWithTransport(array $options = []): CapturingTransport
    {
        $transport = new CapturingTransport();
        TestSdk::init(ClientBuilder::create([
            'dsn' => 'https://public@example.com/1',
            'default_integrations' => false,
        ] + $options)->setTransport($transport)->getClient());

        return $transport;
    }

    private function createSqsClient(callable ...$mockedResults): SqsClient
    {
        return new SqsClient([
            'region' => 'eu-west-1',
            'version' => 'latest',
            'credentials' => false,
            'handler' => new MockHandler($mockedResults),
        ]);
    }

    /**
     * @return Span[]
     */
    private function childSpans(Transaction $transaction): array
    {
        $spans = $transaction->getSpanRecorder()?->getSpans() ?? [];

        return array_values(array_filter($spans, static fn (Span $span) => $span !== $transaction));
    }
}
