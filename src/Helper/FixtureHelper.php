<?php

namespace RandomFakerBundle\Helper;

use DateTimeInterface;
use Doctrine\DBAL\ParameterType;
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

class FixtureHelper
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly string $locale,
    ) {
    }

    public function camelToSnakeCase(string $input): string
    {
        return strtolower(preg_replace('/(?<=[a-z0-9])([A-Z])/', '_$1', $input));
    }

    public function getFields(ReflectionClass $reflectionClass, string $fieldName): array
    {
        $yamlFile = $this->getYamlFile($reflectionClass);

        $data = Yaml::parseFile($yamlFile['newFilePath'], flags: Yaml::PARSE_DATETIME);

        $dataFields = $data['fields'] ?? [];
        $fields     = [];

        if (array_key_exists($fieldName, $dataFields)) {
            foreach ($dataFields[$fieldName] as $key => $value) {
                $fields[] = [
                    'name'       => $this->getNameFaker($key),
                    'nameFaker'  => $key,
                    'parameters' => $value['parameters'] ?? [],
                ];
            }
        }

        return $fields;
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

    public function getNameFaker(string $name): false|string
    {
        $finder = new Finder();
        $finder->files()
            ->in(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'Attribute')
            ->name('Faker' . ucfirst($name) . '.php');

        $name = '';

        foreach ($finder as $file) {
            $name = $file->getRealPath();
        }

        return $name;
    }

    public function getOrder(ReflectionClass $reflectionClass): mixed
    {
        $yamlFile = $this->getYamlFile($reflectionClass);

        $data = Yaml::parseFile($yamlFile['newFilePath'], flags: Yaml::PARSE_DATETIME);

        return $data['order'] ?? null;
    }

    public function getRandomFaker(string $columnType, ?int $length = null, ?int $precision = null)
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

                return $faker->numberBetween(-9223372036854775808, 9223372036854775807);
            case 'smallint':
                if ($length) {
                    return $faker->numberBetween(0, $length);
                }

                return $faker->numberBetween(-32768, 32767);
            case 'string':
                if ($length) {
                    return $faker->text($length);
                }

                return $faker->word();
            case 'text':
                if ($length) {
                    return $faker->text($length);
                }

                return $faker->text();
            case 'boolean':
                return $faker->numberBetween(0, 1);
            case 'decimal':
            case 'float':
                if ($precision) {
                    return $faker->randomFloat($precision);
                }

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
                return json_decode(json_encode($faker->randomElement()));
            case 'binary':
                return implode('', $faker->randomElements(['0', '1'], 16));
            case 'blob':
                return implode('', $faker->randomElements(['0', '1'], 32));
            case 'guid':
                return $faker->uuid();
            default:
                return $faker->word();
        }
    }

    public function getRecords(ReflectionClass $reflectionClass): mixed
    {
        $yamlFile = $this->getYamlFile($reflectionClass);

        $data = Yaml::parseFile($yamlFile['newFilePath'], flags: Yaml::PARSE_DATETIME);

        return $data['records'] ?? 0;
    }

    public function getTotalNumberOfEntity(array $entities, string $entityName): ?int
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

    public function getYamlFile(ReflectionClass $reflectionClass): array
    {
        $originalFilePath = $reflectionClass->getFileName();

        $filePathWithoutExt = pathinfo($originalFilePath, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . pathinfo($originalFilePath, PATHINFO_FILENAME);

        $newExtension = '.yaml';

        $newFilePath = $filePathWithoutExt . $newExtension;

        return ['fileExists' => file_exists($newFilePath), 'newFilePath' => $newFilePath];
    }

    public function isAssociationNullable(ReflectionClass $reflectionClass, string $associationName, array $joinColumns): ?bool
    {
        if ($fields = $this->getFields($reflectionClass, $associationName)) {
            foreach ($fields as $field) {
                if (isset($field['nameFaker']) && $field['nameFaker'] == 'nullable') {
                    return $field['parameters']['nullable'] ?? null;
                }
            }
        }

        foreach ($joinColumns as $joinColumn) {
            return $joinColumn['nullable'] ?? null;
        }

        return null;
    }

    public function isAssociationUnique(ReflectionClass $reflectionClass, string $associationName, array $joinColumns): ?bool
    {
        if ($fields = $this->getFields($reflectionClass, $associationName)) {
            foreach ($fields as $field) {
                if (isset($field['nameFaker']) && $field['nameFaker'] == 'unique') {
                    return $field['parameters']['unique'] ?? false;
                }
            }
        }

        foreach ($joinColumns as $joinColumn) {
            return $joinColumn['unique'] ?? false;
        }

        return false;
    }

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
        $platform   = $connection->getDatabasePlatform();

        $quotedColumns = array_map(static fn (mixed $column): string => $platform->quoteSingleIdentifier((string) $column), $columns);

        $progressBar = new ProgressBar($output, count($datas));
        $progressBar->setFormat('debug');

        $connection->beginTransaction();

        try {
            foreach ($datas as $row) {
                $values = [];
                $types  = [];

                foreach (array_keys($quotedColumns) as $index) {
                    $value    = $this->toDatabaseValue($row[$index] ?? null);
                    $values[] = $value;
                    $types[]  = match (true) {
                        $value === null => ParameterType::NULL,
                        is_int($value)  => ParameterType::INTEGER,
                        default         => ParameterType::STRING,
                    };
                }

                $connection->executeStatement(
                    'INSERT INTO ' . $platform->quoteIdentifier($table) . ' (' . implode(', ', $quotedColumns) . ') VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')',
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

    private function toDatabaseValue(mixed $value): int|string|null
    {
        return match (true) {
            $value === null, is_int($value), is_string($value) => $value,
            is_bool($value)                                    => (int) $value,
            is_float($value)                                   => (string) $value,
            $value instanceof DateTimeInterface                => $value->format('Y-m-d H:i:s'),
            $value instanceof Stringable                       => (string) $value,
            default                                            => (string) json_encode($value),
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
}
