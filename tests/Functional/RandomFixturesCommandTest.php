<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Functional;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use RandomFakerBundle\Command\RandomFixturesCommand;
use RandomFakerBundle\Helper\FixtureHelper;
use RandomFakerBundle\Tests\Database;
use RandomFakerBundle\Tests\Fixtures\Valid\Author;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class RandomFixturesCommandTest extends TestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = Database::createEntityManager('Valid');

        self::assertSame(Command::SUCCESS, $this->runCommand($this->entityManager));
    }

    public function testGeneratesConfiguredNumberOfRows(): void
    {
        self::assertSame(5, Database::count($this->entityManager, 'SELECT COUNT(*) FROM author'));
        self::assertSame(20, Database::count($this->entityManager, 'SELECT COUNT(*) FROM book'));
        self::assertSame(5, Database::count($this->entityManager, 'SELECT COUNT(*) FROM profile'));
    }

    public function testSkipsEntitiesWithoutYamlFileOrOrder(): void
    {
        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM tag'));
        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM draft'));
    }

    public function testUniqueColumnsHoldDistinctValues(): void
    {
        self::assertSame(5, Database::count($this->entityManager, 'SELECT COUNT(DISTINCT name) FROM author'));
        self::assertSame(20, Database::count($this->entityManager, 'SELECT COUNT(DISTINCT isbn_code) FROM book'));
    }

    public function testUniqueManyToOneUsesEachTargetOnce(): void
    {
        self::assertSame(5, Database::count($this->entityManager, 'SELECT COUNT(DISTINCT author_id) FROM profile'));
    }

    public function testForeignKeysReferenceExistingRows(): void
    {
        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM book WHERE author_id NOT IN (SELECT id FROM author)'));
        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM profile WHERE author_id NOT IN (SELECT id FROM author)'));
    }

    public function testIgnoredFieldIsNeverFilled(): void
    {
        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM author WHERE bio IS NOT NULL'));
    }

    public function testNullableOptionForcesAValue(): void
    {
        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM book WHERE price IS NULL'));
    }

    public function testDecimalValuesRespectPrecisionAndScale(): void
    {
        $ratings = $this->entityManager->getConnection()->fetchFirstColumn('SELECT rating FROM author');

        self::assertCount(5, $ratings);

        foreach ($ratings as $rating) {
            self::assertIsNumeric($rating);
            self::assertLessThan(100, (float) $rating);
            self::assertEqualsWithDelta(round((float) $rating, 2), (float) $rating, 0.000001);
        }
    }

    public function testShortStringColumnsFitTheirLength(): void
    {
        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM author WHERE LENGTH(code) > 3'));
    }

    public function testApplicationCanInsertAfterTheFixtures(): void
    {
        $author            = new Author();
        $author->name      = 'Nouvel auteur';
        $author->birthDate = new DateTime('2000-01-01');
        $author->rating    = '1.00';
        $author->code      = 'new';

        $this->entityManager->persist($author);
        $this->entityManager->flush();

        self::assertSame(6, $author->id);
    }

    public function testFailsWhenAUniqueRelationCannotBeSatisfied(): void
    {
        $entityManager = Database::createEntityManager('UniqueRelation');

        try {
            $this->runCommand($entityManager);
            self::fail('Une RuntimeException était attendue.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('owner', $exception->getMessage());
        }

        self::assertSame(2, Database::count($entityManager, 'SELECT COUNT(*) FROM owner'));
        self::assertSame(0, Database::count($entityManager, 'SELECT COUNT(*) FROM pet'));
    }

    public function testFailsWhenAUniqueColumnCannotBeSatisfied(): void
    {
        $entityManager = Database::createEntityManager('UniqueColumn');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('enabled');

        $this->runCommand($entityManager);
    }

    private function runCommand(EntityManagerInterface $entityManager): int
    {
        $command = new RandomFixturesCommand($entityManager, new FixtureHelper($entityManager, 'fr_FR'), 'fr_FR');

        return (new CommandTester($command))->execute([]);
    }
}
