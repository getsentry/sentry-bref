<?php

declare(strict_types=1);

// @php-cs-fixer-ignore static_lambda Laravel binds the closures of custom drivers

namespace Sentry\Bref\Laravel;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel as HttpKernelInterface;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\ServiceProvider;
use Sentry\Bref\AwsSdk\AwsSdkTracer;
use Sentry\Bref\BrefSpans;
use Sentry\Bref\Laravel\Middleware\SentryApm;
use Sentry\Bref\Laravel\Queue\TracedSqsConnector;
use Sentry\SentrySdk;

class BrefSentryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Before the application registers its own drivers, so that it can still replace these ones
        $this->traceAwsClientsOfLaravel();
    }

    public function boot(): void
    {
        $this->registerHttpMiddleware();

        // Once all providers are booted, so that this listener runs after sentry-laravel's,
        // which creates the job's transaction
        $this->app->booted(function () {
            $this->app['events']->listen(JobProcessing::class, static function (): void {
                $transaction = SentrySdk::getCurrentHub()->getTransaction();
                if ($transaction) {
                    // e.g. the cold start, when the job is the first one processed by the Lambda instance
                    BrefSpans::loadBrefSpans($transaction);
                }
            });
        });
    }

    /**
     * The AWS SDK clients that Laravel creates for SQS queues and S3 disks.
     */
    private function traceAwsClientsOfLaravel(): void
    {
        $this->callAfterResolving('queue', static function (QueueManager $queue): void {
            $queue->addConnector('sqs', static fn () => new TracedSqsConnector());
        });

        $this->callAfterResolving('filesystem', static function (FilesystemManager $filesystem): void {
            // Laravel's own driver, with its client traced
            // Not a static closure: some versions of Laravel 13 bind it to the filesystem manager
            $filesystem->extend('s3', function (Application $app, array $config) use ($filesystem): Filesystem {
                $disk = $filesystem->createS3Driver($config);
                if ($disk instanceof AwsS3V3Adapter) {
                    AwsSdkTracer::trace($disk->getClient());
                }

                return $disk;
            });
        });
    }

    private function registerHttpMiddleware(): void
    {
        // @phpstan-ignore-next-line
        if ($this->app instanceof \Laravel\Lumen\Application) { // phpcs:ignore
            // @phpstan-ignore-next-line
            $this->app->middleware(SentryApm::class);
        } elseif ($this->app->bound(HttpKernelInterface::class)) {
            $httpKernel = $this->app->make(HttpKernelInterface::class);
            if ($httpKernel instanceof \Illuminate\Foundation\Http\Kernel) { // phpcs:ignore
                $httpKernel->pushMiddleware(SentryApm::class);
            }
        }
    }
}
