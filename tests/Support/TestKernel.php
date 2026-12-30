<?php

declare(strict_types=1);

namespace Sentry\Bref\Test\Support;

use Sentry\Bref\Symfony\BrefSentryBundle;
use Sentry\SentryBundle\SentryBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Kernel;

/**
 * A Symfony application with the Sentry bundle.
 */
final class TestKernel extends Kernel
{
    private string $directory;

    public function __construct()
    {
        $this->directory = sys_get_temp_dir() . '/sentry-bref-kernel-' . bin2hex(random_bytes(6));

        parent::__construct('test', false);
    }

    public function registerBundles(): iterable
    {
        return [new SentryBundle(), new BrefSentryBundle()];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            // Usually registered by FrameworkBundle
            $container->register(RequestStack::class);
            // sentry-symfony reads the version of the application by default, which is not installed by Composer
            $container->setParameter('env(SENTRY_RELEASE)', '1.0.0');
            $container->loadFromExtension('sentry', ['dsn' => 'https://public@example.com/1']);
        });
    }

    public function getProjectDir(): string
    {
        return $this->directory;
    }

    public function getCacheDir(): string
    {
        return $this->directory . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->directory . '/log';
    }
}
