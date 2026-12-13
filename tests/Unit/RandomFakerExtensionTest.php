<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RandomFakerBundle\Command\RandomFixturesCommand;
use RandomFakerBundle\DependencyInjection\RandomFakerExtension;
use RandomFakerBundle\Helper\FixtureHelper;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class RandomFakerExtensionTest extends TestCase
{
    public function testRegistersServicesWithTheDefaultLocale(): void
    {
        $container = new ContainerBuilder();

        (new RandomFakerExtension())->load([], $container);

        self::assertSame('fr_FR', $container->getParameter('random_faker.locale'));
        self::assertTrue($container->hasDefinition(RandomFixturesCommand::class));
        self::assertTrue($container->hasDefinition(FixtureHelper::class));
    }

    public function testUsesTheConfiguredLocale(): void
    {
        $container = new ContainerBuilder();

        (new RandomFakerExtension())->load([['locale' => 'en_US']], $container);

        self::assertSame('en_US', $container->getParameter('random_faker.locale'));
    }

    public function testRejectsAnEmptyLocale(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new RandomFakerExtension())->load([['locale' => '']], new ContainerBuilder());
    }
}
