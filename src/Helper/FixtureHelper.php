<?php

namespace RandomFakerBundle\Helper;

use DateTimeInterface;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Faker\Factory;
use ReflectionClass;
use Stringable;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * @phpstan-type Field array{name: string, nameFaker: string, parameters: array<array-key, mixed>}
 * @phpstan-type FixtureConfig array{records: int, order: int|null, fields: array<string, array<int, Field>>}
 */
class FixtureHelper
{
    /** @var array<string, FixtureConfig> */
    private array $configs = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly string $locale,
    ) {
    }

    public function camelToSnakeCase(string $input): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', '_$1', $input));
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     *
     * @return array<int, Field>
     */
    public function getFields(ReflectionClass $reflectionClass, string $fieldName): array
    {
        return $this->getFixtureConfig($reflectionClass)['fields'][$fieldName] ?? [];
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return array{type: int, joinColumns: list<array<string, mixed>>}
     */
    public function getAssociationMapping(ClassMetadata $metadata, string $associationName): array
    {
        $mapping = $metadata->getAssociationMapping($associationName);
        $data    = $this->mappingToArray($mapping);

        $joinColumns = [];
        if (is_array($data['joinColumns'] ?? null)) {
            foreach ($data['joinColumns'] as $joinColumn) {
                $joinColumn = $this->mappingToArray($joinColumn);
                $joinColumn['nullable'] ??= true;
                $joinColumns[] = $joinColumn;
            }
        }

        return ['type' => $this->associationType($mapping), 'joinColumns' => $joinColumns];
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return array<string, mixed>
     */
    public function getFieldMapping(ClassMetadata $metadata, string $fieldName): array
    {
        return $this->mappingToArray($metadata->getFieldMapping($fieldName));
    }

    public function getNameFaker(string $name): string
    {
        $finder = new Finder();
        $finder->files()
            ->in(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'Attribute')
            ->name('Faker' . ucfirst($name) . '.php');

        $path = '';

        foreach ($finder as $file) {
            $path = (string) $file->getRealPath();

            if (str_contains($path, DIRECTORY_SEPARATOR . 'Locales' . DIRECTORY_SEPARATOR)) {
                break;
            }
        }

        return $path;
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     */
    public function getOrder(ReflectionClass $reflectionClass): ?int
    {
        return $this->getFixtureConfig($reflectionClass)['order'];
    }

    public function getRandomFaker(string $columnType, ?int $length = null, ?int $precision = null, ?int $scale = null): mixed
    {
        $faker = Factory::create($this->locale);

        switch ($columnType) {
            case 'integer':
                if ($length) {
                    return $faker->numberBetween(0, $length);
                }

                return $faker->numberBetween(-2147483648);
            case 'bigint':
                if ($length) {
                    return $faker->numberBetween(0, $length);
                }

                return $faker->numberBetween(PHP_INT_MIN, PHP_INT_MAX);
            case 'smallint':
                if ($length) {
                    return $faker->numberBetween(0, $length);
                }

                return $faker->numberBetween(-32768, 32767);
            case 'string':
                if ($length) {
                    return $length >= 5 ? $faker->text($length) : $faker->lexify(str_repeat('?', $length));
                }

                return $faker->word();
            case 'text':
                if ($length) {
                    return $length >= 5 ? $faker->text($length) : $faker->lexify(str_repeat('?', $length));
                }

                return $faker->text();
            case 'boolean':
                return $faker->boolean();
            case 'decimal':
                $precision ??= 10;
                $scale ??= 0;

                return number_format($faker->randomFloat($scale, 0, 10 ** ($precision - $scale) - 10 ** -$scale), $scale, '.', '');
            case 'float':
                return $faker->randomFloat();
            case 'date':
                return $faker->date();
            case 'datetime':
                return $faker->dateTime();
            case 'datetimetz':
                return $faker->dateTimeAD();
            case 'time':
                return $faker->time();
            case 'array':
                return $faker->randomElement();
            case 'json':
                return json_encode($faker->randomElement());
            case 'object':
                return json_decode((string) json_encode($faker->randomElement()));
            case 'binary':
                return $faker->regexify('[01]{16}');
            case 'blob':
                return $faker->regexify('[01]{32}');
            case 'guid':
                return $faker->uuid();
            default:
                return $faker->word();
        }
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     */
    public function getRecords(ReflectionClass $reflectionClass): int
    {
        return $this->getFixtureConfig($reflectionClass)['records'];
    }

    /**
     * @param iterable<array{name: string, records: int}> $entities
     */
    public function getTotalNumberOfEntity(iterable $entities, string $entityName): ?int
    {
        $records = null;

        foreach ($entities as $entity) {
            if ($entity['name'] === $entityName) {
                $records = $entity['records'];
            }
        }

        return $records;
    }

    public function getTypeAssociation(int $association): string
    {
        return match ($association) {
            ClassMetadata::ONE_TO_ONE   => 'OneToOne',
            ClassMetadata::MANY_TO_ONE  => 'ManyToOne',
            ClassMetadata::ONE_TO_MANY  => 'OneToMany',
            ClassMetadata::MANY_TO_MANY => 'ManyToMany',
            default                     => '',
        };
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     *
     * @return array{fileExists: bool, newFilePath: string}
     */
    public function getYamlFile(ReflectionClass $reflectionClass): array
    {
        $originalFilePath = $reflectionClass->getFileName();

        if ($originalFilePath === false) {
            return ['fileExists' => false, 'newFilePath' => ''];
        }

        $newFilePath = pathinfo($originalFilePath, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . pathinfo($originalFilePath, PATHINFO_FILENAME) . '.yaml';

        return ['fileExists' => file_exists($newFilePath), 'newFilePath' => $newFilePath];
    }

    /**
     * @param ReflectionClass<object>    $reflectionClass
     * @param list<array<string, mixed>> $joinColumns
     */
    public function isAssociationNullable(ReflectionClass $reflectionClass, string $associationName, array $joinColumns): bool
    {
        foreach ($this->getFields($reflectionClass, $associationName) as $field) {
            if ($field['nameFaker'] === 'nullable' && isset($field['parameters']['nullable'])) {
                return (bool) $field['parameters']['nullable'];
            }
        }

        foreach ($joinColumns as $joinColumn) {
            return (bool) ($joinColumn['nullable'] ?? false);
        }

        return false;
    }

    /**
     * @param ReflectionClass<object>    $reflectionClass
     * @param list<array<string, mixed>> $joinColumns
     */
    public function isAssociationUnique(ReflectionClass $reflectionClass, string $associationName, array $joinColumns): bool
    {
        foreach ($this->getFields($reflectionClass, $associationName) as $field) {
            if ($field['nameFaker'] === 'unique') {
                return (bool) ($field['parameters']['unique'] ?? false);
            }
        }

        foreach ($joinColumns as $joinColumn) {
            return (bool) ($joinColumn['unique'] ?? false);
        }

        return false;
    }

    /**
     * @param class-string $className
     */
    public function isGeneratedValue(string $className, string $propertyName): bool
    {
        $metadata = $this->entityManager->getClassMetadata($className);

        return $metadata->isIdentifier($propertyName) && !$metadata->isIdentifierNatural();
    }

    /**
     * @param array<int, array<int, mixed>> $datas
     */
    public function insertFixtures(OutputInterface $output, string $table, array $datas): void
    {
        $columns = array_shift($datas);

        if ($columns === null || $datas === []) {
            return;
        }

        $connection = $this->entityManager->getConnection();

        $columns = array_map(static fn (mixed $column): string => is_scalar($column) ? (string) $column : '', $columns);

        $progressBar = new ProgressBar($output, count($datas));
        $progressBar->setFormat('debug');

        $connection->beginTransaction();

        try {
            foreach ($datas as $row) {
                $values = [];
                $types  = [];

                foreach (array_keys($columns) as $index) {
                    $value    = $this->toDatabaseValue($row[$index] ?? null);
                    $values[] = $value;
                    $types[]  = match (true) {
                        $value === null => ParameterType::NULL,
                        is_bool($value) => ParameterType::BOOLEAN,
                        is_int($value)  => ParameterType::INTEGER,
                        default         => ParameterType::STRING,
                    };
                }

                $connection->executeStatement(
                    'INSERT INTO ' . $table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')',
                    $values,
                    $types,
                );

                $progressBar->advance();
            }

            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }

        $progressBar->finish();
    }

    /**
     * @param class-string $className
     */
    public function synchronizeIdentifierSequence(string $className): void
    {
        $connection = $this->entityManager->getConnection();
        $platform   = $connection->getDatabasePlatform();
        $metadata   = $this->entityManager->getClassMetadata($className);

        if (!$platform instanceof PostgreSQLPlatform || $metadata->isIdentifierNatural() || $metadata->isIdentifierComposite) {
            return;
        }

        $quoteStrategy = $this->entityManager->getConfiguration()->getQuoteStrategy();
        $table         = $quoteStrategy->getTableName($metadata, $platform);
        $column        = $quoteStrategy->getColumnName($metadata->getSingleIdentifierFieldName(), $metadata, $platform);

        $sequence = $metadata->isIdGeneratorSequence()
            ? $connection->quote($quoteStrategy->getSequenceName($metadata->sequenceGeneratorDefinition, $metadata, $platform))
            : 'pg_get_serial_sequence(' . $connection->quote($table) . ', ' . $connection->quote($column) . ')';

        $connection->executeQuery('SELECT setval(' . $sequence . ', (SELECT COALESCE(MAX(' . $column . '), 0) + 1 FROM ' . $table . '), false)');
    }

    private function toDatabaseValue(mixed $value): bool|int|string|null
    {
        return match (true) {
            $value === null, is_bool($value), is_int($value), is_string($value) => $value,
            is_float($value)                                                    => (string) $value,
            $value instanceof DateTimeInterface                                 => $value->format('Y-m-d H:i:s'),
            $value instanceof Stringable                                        => (string) $value,
            default                                                             => (string) json_encode($value),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function mappingToArray(mixed $mapping): array
    {
        if (is_object($mapping)) {
            $mapping = get_object_vars($mapping);
        }

        $result = [];
        if (is_array($mapping)) {
            foreach ($mapping as $key => $value) {
                $result[(string) $key] = $value;
            }
        }

        return $result;
    }

    private function associationType(mixed $mapping): int
    {
        if (is_object($mapping) && method_exists($mapping, 'type')) {
            $type = $mapping->type();
        } else {
            $type = $this->mappingToArray($mapping)['type'] ?? 0;
        }

        return is_int($type) ? $type : 0;
    }

    /**
     * @param ReflectionClass<object> $reflectionClass
     *
     * @return FixtureConfig
     */
    private function getFixtureConfig(ReflectionClass $reflectionClass): array
    {
        $className = $reflectionClass->getName();

        if (isset($this->configs[$className])) {
            return $this->configs[$className];
        }

        $yamlFile = $this->getYamlFile($reflectionClass);
        $data     = $yamlFile['fileExists'] ? Yaml::parseFile($yamlFile['newFilePath'], Yaml::PARSE_DATETIME) : [];
        $data     = is_array($data) ? $data : [];

        $fields = [];
        foreach (is_array($data['fields'] ?? null) ? $data['fields'] : [] as $fieldName => $formatters) {
            $fields[(string) $fieldName] = [];

            foreach (is_array($formatters) ? $formatters : [] as $nameFaker => $options) {
                $parameters = is_array($options) && is_array($options['parameters'] ?? null) ? $options['parameters'] : [];

                $fields[(string) $fieldName][] = [
                    'name'       => $this->getNameFaker((string) $nameFaker),
                    'nameFaker'  => (string) $nameFaker,
                    'parameters' => $parameters,
                ];
            }
        }

        return $this->configs[$className] = [
            'records' => is_numeric($data['records'] ?? null) ? (int) $data['records'] : 0,
            'order'   => is_numeric($data['order'] ?? null) ? (int) $data['order'] : null,
            'fields'  => $fields,
        ];
    }
}
