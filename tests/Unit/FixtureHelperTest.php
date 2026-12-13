<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests\Unit;

use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RandomFakerBundle\Helper\FixtureHelper;
use RandomFakerBundle\Tests\Database;
use RandomFakerBundle\Tests\Fixtures\Valid\Author;
use RandomFakerBundle\Tests\Fixtures\Valid\Book;
use RandomFakerBundle\Tests\Fixtures\Valid\Draft;
use RandomFakerBundle\Tests\Fixtures\Valid\Profile;
use RandomFakerBundle\Tests\Fixtures\Valid\Tag;
use ReflectionClass;
use Symfony\Component\Console\Output\NullOutput;
use Throwable;

final class FixtureHelperTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private FixtureHelper $helper;

    protected function setUp(): void
    {
        $this->entityManager = Database::createEntityManager('Valid');
        $this->helper        = new FixtureHelper($this->entityManager, 'fr_FR');
    }

    public function testCamelToSnakeCase(): void
    {
        self::assertSame('published_at', $this->helper->camelToSnakeCase('publishedAt'));
        self::assertSame('name', $this->helper->camelToSnakeCase('name'));
    }

    public function testYamlFileIsFoundNextToTheEntity(): void
    {
        $yamlFile = $this->helper->getYamlFile(new ReflectionClass(Author::class));

        self::assertTrue($yamlFile['fileExists']);
        self::assertStringEndsWith('Author.yaml', $yamlFile['newFilePath']);
        self::assertFalse($this->helper->getYamlFile(new ReflectionClass(Tag::class))['fileExists']);
    }

    public function testReadsRecordsAndOrder(): void
    {
        self::assertSame(5, $this->helper->getRecords(new ReflectionClass(Author::class)));
        self::assertSame(1, $this->helper->getOrder(new ReflectionClass(Author::class)));
        self::assertSame(3, $this->helper->getRecords(new ReflectionClass(Draft::class)));
        self::assertNull($this->helper->getOrder(new ReflectionClass(Draft::class)));
        self::assertSame(0, $this->helper->getRecords(new ReflectionClass(Tag::class)));
    }

    public function testReadsFieldsWithTheirParameters(): void
    {
        $fields = $this->helper->getFields(new ReflectionClass(Book::class), 'title');

        self::assertCount(1, $fields);
        self::assertSame('sentence', $fields[0]['nameFaker']);
        self::assertSame(['nbWords' => 3], $fields[0]['parameters']);
        self::assertStringEndsWith('FakerSentence.php', $fields[0]['name']);
        self::assertSame([], $this->helper->getFields(new ReflectionClass(Book::class), 'publishedAt'));
    }

    public function testLocaleSpecificFormatterTakesPrecedence(): void
    {
        self::assertStringContainsString('Locales' . DIRECTORY_SEPARATOR . 'fr_FR', $this->helper->getNameFaker('siret'));
        self::assertStringContainsString('Locales' . DIRECTORY_SEPARATOR . 'fr_FR', $this->helper->getNameFaker('siren'));
    }

    public function testUnknownFormatterHasNoAttributeFile(): void
    {
        self::assertSame('', $this->helper->getNameFaker('doesNotExist'));
    }

    public function testReadsAssociationMapping(): void
    {
        $mapping = $this->helper->getAssociationMapping($this->metadata(Book::class), 'author');

        self::assertSame(ClassMetadata::MANY_TO_ONE, $mapping['type']);
        self::assertSame('ManyToOne', $this->helper->getTypeAssociation($mapping['type']));
        self::assertSame('author_id', $mapping['joinColumns'][0]['name']);
        self::assertFalse($mapping['joinColumns'][0]['nullable']);
        self::assertFalse($this->helper->isAssociationNullable(new ReflectionClass(Book::class), 'author', $mapping['joinColumns']));
        self::assertFalse($this->helper->isAssociationUnique(new ReflectionClass(Book::class), 'author', $mapping['joinColumns']));

        $profileMapping = $this->helper->getAssociationMapping($this->metadata(Profile::class), 'author');

        self::assertTrue($this->helper->isAssociationUnique(new ReflectionClass(Profile::class), 'author', $profileMapping['joinColumns']));
    }

    public function testReadsFieldMapping(): void
    {
        $mapping = $this->helper->getFieldMapping($this->metadata(Book::class), 'isbn');

        self::assertSame('string', $mapping['type']);
        self::assertSame(20, $mapping['length']);
        self::assertTrue($mapping['unique']);
        self::assertSame('isbn_code', $this->metadata(Book::class)->getColumnName('isbn'));
    }

    public function testDetectsGeneratedIdentifiers(): void
    {
        self::assertTrue($this->helper->isGeneratedValue(Author::class, 'id'));
        self::assertFalse($this->helper->isGeneratedValue(Author::class, 'name'));
    }

    public function testCountsRecordsOfATargetEntity(): void
    {
        $entities = [['name' => Author::class, 'records' => 5], ['name' => Book::class, 'records' => 20]];

        self::assertSame(20, $this->helper->getTotalNumberOfEntity($entities, Book::class));
        self::assertNull($this->helper->getTotalNumberOfEntity($entities, Tag::class));
    }

    /**
     * @return iterable<string, array{string, int|null, int|null, int|null, callable(mixed): bool}>
     */
    public static function columnTypes(): iterable
    {
        yield 'integer' => ['integer', null, null, null, static fn (mixed $value): bool => is_int($value)];
        yield 'smallint' => ['smallint', null, null, null, static fn (mixed $value): bool => is_int($value) && $value >= -32768 && $value <= 32767];
        yield 'boolean' => ['boolean', null, null, null, static fn (mixed $value): bool => is_bool($value)];
        yield 'decimal' => ['decimal', null, 5, 2, static fn (mixed $value): bool => is_string($value) && preg_match('/^\d{1,3}\.\d{2}$/', $value) === 1];
        yield 'float' => ['float', null, null, null, static fn (mixed $value): bool => is_float($value)];
        yield 'short string' => ['string', 3, null, null, static fn (mixed $value): bool => is_string($value) && strlen($value) === 3];
        yield 'string' => ['string', 20, null, null, static fn (mixed $value): bool => is_string($value) && strlen($value) <= 20];
        yield 'date' => ['date', null, null, null, static fn (mixed $value): bool => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1];
        yield 'datetime' => ['datetime', null, null, null, static fn (mixed $value): bool => $value instanceof DateTimeInterface];
        yield 'json' => ['json', null, null, null, static fn (mixed $value): bool => is_string($value) && json_decode($value) !== null];
        yield 'guid' => ['guid', null, null, null, static fn (mixed $value): bool => is_string($value) && preg_match('/^[0-9a-f-]{36}$/', $value) === 1];
        yield 'binary' => ['binary', null, null, null, static fn (mixed $value): bool => is_string($value) && preg_match('/^[01]{16}$/', $value) === 1];
        yield 'blob' => ['blob', null, null, null, static fn (mixed $value): bool => is_string($value) && preg_match('/^[01]{32}$/', $value) === 1];
    }

    /**
     * @param callable(mixed): bool $isValid
     */
    #[DataProvider('columnTypes')]
    public function testGeneratesValuesMatchingTheColumnType(string $type, ?int $length, ?int $precision, ?int $scale, callable $isValid): void
    {
        for ($i = 0; $i < 20; ++$i) {
            self::assertTrue($isValid($this->helper->getRandomFaker($type, $length, $precision, $scale)));
        }
    }

    public function testInsertsRowsWithConvertedValues(): void
    {
        $this->helper->insertFixtures(new NullOutput(), 'author', [
            $this->columns(['id', 'name', 'active', 'bio', 'birthDate', 'rating', 'code']),
            [1, 'Alice', true, null, '1990-01-31', '12.50', 'abc'],
            [2, 'Bob', false, 'Bio', new DateTimeImmutable('1985-06-15 10:00:00'), '1.00', 'def'],
        ]);

        $rows = $this->entityManager->getConnection()->fetchAllAssociative('SELECT name, active, bio, rating FROM author ORDER BY name');

        self::assertCount(2, $rows);
        self::assertSame('Alice', $rows[0]['name']);
        self::assertTrue((bool) $rows[0]['active']);
        self::assertNull($rows[0]['bio']);
        self::assertFalse((bool) $rows[1]['active']);
        self::assertEqualsWithDelta(12.5, is_numeric($rows[0]['rating']) ? (float) $rows[0]['rating'] : 0.0, 0.001);
    }

    public function testRollsBackTheTableWhenAnInsertFails(): void
    {
        try {
            $this->helper->insertFixtures(new NullOutput(), 'author', [
                $this->columns(['id', 'name', 'active', 'birthDate', 'rating', 'code']),
                [1, 'Same', true, '1990-01-31', '1.00', 'abc'],
                [2, 'Same', true, '1990-01-31', '1.00', 'abc'],
            ]);
            self::fail('Une exception était attendue.');
        } catch (Throwable) {
        }

        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM author'));
    }

    public function testIgnoresEmptyData(): void
    {
        $this->helper->insertFixtures(new NullOutput(), 'author', [['name']]);
        $this->helper->insertFixtures(new NullOutput(), 'author', []);

        self::assertSame(0, Database::count($this->entityManager, 'SELECT COUNT(*) FROM author'));
    }

    /**
     * @param list<string> $fieldNames
     *
     * @return list<string>
     */
    private function columns(array $fieldNames): array
    {
        return array_map(fn (string $fieldName): string => $this->metadata(Author::class)->getColumnName($fieldName), $fieldNames);
    }

    /**
     * @param class-string $className
     *
     * @return ClassMetadata<object>
     */
    private function metadata(string $className): ClassMetadata
    {
        return $this->entityManager->getClassMetadata($className);
    }
}
