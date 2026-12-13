<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Functional\App;

use Composer\InstalledVersions;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Psr\Log\NullLogger;
use RandomFakerBundle\RandomFakerBundle;
use RandomFakerBundle\Tests\Database;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

final class TestKernel extends Kernel
{
    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new DoctrineBundle(),
            new RandomFakerBundle(),
        ];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $framework = [
                'secret'               => 'test',
                'test'                 => true,
                'http_method_override' => false,
                'php_errors'           => ['log' => true],
            ];

            $symfonyVersion = (string) InstalledVersions::getVersion('symfony/http-kernel');

            if (version_compare($symfonyVersion, '6.2', '>=')) {
                $framework['handle_all_throwables'] = true;
            }

            if (version_compare($symfonyVersion, '7.0', '<')) {
                $framework['annotations'] = false;
            }

            $container->loadFromExtension('framework', $framework);

            $container->loadFromExtension('doctrine', [
                'dbal' => ['url' => Database::url()],
                'orm'  => self::ormConfiguration(),
            ]);

            $container->loadFromExtension('random_faker', ['locale' => 'en_US']);

            $container->register('logger', NullLogger::class);
        });
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/random-faker-bundle/' . md5(self::VERSION . PHP_VERSION . Database::url()) . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/random-faker-bundle/log';
    }

    /**
     * @return array<string, mixed>
     */
    private static function ormConfiguration(): array
    {
        $orm = [
            'mappings' => [
                'Valid' => [
                    'type'      => 'attribute',
                    'dir'       => dirname(__DIR__, 2) . '/Fixtures/Valid',
                    'prefix'    => 'RandomFakerBundle\Tests\Fixtures\Valid',
                    'is_bundle' => false,
                ],
            ],
        ];

        $bundleVersion = (string) InstalledVersions::getVersion('doctrine/doctrine-bundle');
        $ormVersion    = (string) InstalledVersions::getVersion('doctrine/orm');

        if (version_compare($bundleVersion, '3.0', '>=')) {
            return $orm;
        }

        $orm['report_fields_where_declared'] = true;

        if (version_compare($bundleVersion, '2.11', '>=')) {
            $orm['enable_lazy_ghost_objects'] = true;
        }

        if (version_compare($bundleVersion, '2.12', '>=')) {
            $orm['controller_resolver'] = ['auto_mapping' => false];
        }

        if (PHP_VERSION_ID >= 80400 && version_compare($bundleVersion, '2.15', '>=') && version_compare($ormVersion, '3.5', '>=')) {
            $orm['enable_native_lazy_objects'] = true;
        }

        return $orm;
    }
}
