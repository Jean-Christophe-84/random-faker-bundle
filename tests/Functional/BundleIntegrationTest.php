<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use RandomFakerBundle\Tests\Database;
use RandomFakerBundle\Tests\Functional\App\TestKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class BundleIntegrationTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testBundleRegistersAConfigurableCommand(): void
    {
        $kernel = self::bootKernel();

        self::assertSame('en_US', self::getContainer()->getParameter('random_faker.locale'));

        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        Database::resetSchema($entityManager);

        $tester = new CommandTester((new Application($kernel))->find('fixtures:random'));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame(5, Database::count($entityManager, 'SELECT COUNT(*) FROM author'));
        self::assertSame(20, Database::count($entityManager, 'SELECT COUNT(*) FROM book'));
    }
}
