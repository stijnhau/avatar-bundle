<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle\Tests\App;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Stijnhau\AvatarBundle\Avatars;
use Stijnhau\AvatarBundle\StijnhauAvatarBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public const string UPLOADS = '/uploads';

    public static function dir(): string
    {
        return sys_get_temp_dir().'/stijnhau_avatar_bundle_tests';
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new DoctrineBundle();
        yield new StijnhauAvatarBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return self::dir().'/cache';
    }

    public function getLogDir(): string
    {
        return self::dir().'/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'default_locale' => 'en',
            'assets' => ['version' => 'v1'],
        ]);
        $container->extension('doctrine', [
            'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
            'orm' => ['mappings' => ['Test' => ['type' => 'attribute', 'is_bundle' => false, 'dir' => __DIR__, 'prefix' => __NAMESPACE__]]],
        ]);
        $container->extension('stijnhau_avatar', ['directory' => self::dir().self::UPLOADS, 'max_size' => '100K']);
        $container->services()->alias('test.avatars', Avatars::class)->public();
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }
}
