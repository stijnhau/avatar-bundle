<?php

declare(strict_types=1);

namespace Stijnhau\AvatarBundle;

use Stijnhau\AvatarBundle\Twig\AvatarExtension;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * stijnhau_avatar:
 *     directory: '%kernel.project_dir%/public/uploads/avatars'
 *     public_path: uploads/avatars     # the same place, as the browser sees it
 *     max_size: 2M                     # PHP's own upload_max_filesize still applies
 */
final class StijnhauAvatarBundle extends AbstractBundle
{
    protected string $extensionAlias = 'stijnhau_avatar';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('directory')->defaultValue('%kernel.project_dir%/public/uploads/avatars')->cannotBeEmpty()->end()
                ->scalarNode('public_path')->defaultValue('uploads/avatars')->cannotBeEmpty()->end()
                ->scalarNode('max_size')
                    ->defaultValue('2M')
                    ->validate()
                        ->ifTrue(static fn (mixed $size): bool => 1 !== preg_match('/^[1-9]\d*[KMG]?$/i', (string) $size))
                        ->thenInvalid('%s is not a size like 2M, 500K or a number of bytes.')
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services()->defaults()->private();

        $services->set(Avatars::class)
            ->args([
                service('doctrine.orm.entity_manager'),
                $config['directory'],
                $config['public_path'],
                ini_parse_quantity((string) $config['max_size']),
                service('assets.packages')->nullOnInvalid(),
            ]);

        $services->set(AvatarExtension::class)
            ->args([service(Avatars::class)])
            ->tag('twig.extension');
    }
}
