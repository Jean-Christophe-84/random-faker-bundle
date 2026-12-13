<?php

namespace RandomFakerBundle\Command;

use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\MappingException;
use Faker\Factory;
use Faker\Generator;
use RandomFakerBundle\Helper\FixtureHelper;
use ReflectionClass;
use ReflectionException;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @phpstan-import-type Field from FixtureHelper
 *
 * @phpstan-type Column array{columnName: string, fields: array<int, Field>, generatedValue: bool, length: int|null, nullable: bool, precision: int|null, scale: int|null, type: string}
 * @phpstan-type Association array{columnName: string, fields: array<int, Field>, nullable: bool, type: string, targetEntity: string}
 * @phpstan-type Entity array{associations: array<string, Association>, columns: array<string, Column>, name: class-string, records: int, order: int|null, table: string}
 */
#[AsCommand(
    name       : 'fixtures:random',
    description: 'Load random fixtures with Faker',
)]
class RandomFixturesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FixtureHelper $fixtureHelper,
        private readonly string $locale,
    ) {
        parent::__construct();
    }

    /**
     * @throws MappingException
     * @throws ReflectionException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $faker = Factory::create($this->locale);
        /** @var array<string, Entity> $entities */
        $entities = [];
        /** @var array<string, list<mixed>> $uniqueColumns */
        $uniqueColumns = [];
        $metaData      = $this->entityManager->getMetadataFactory()->getAllMetadata();

        $platform      = $this->entityManager->getConnection()->getDatabasePlatform();
        $quoteStrategy = $this->entityManager->getConfiguration()->getQuoteStrategy();

        usort($metaData, static fn (ClassMetadata $a, ClassMetadata $b): int => strcmp($a->getName(), $b->getName()));

        foreach ($metaData as $meta) {
            $reflectionClass = new ReflectionClass($meta->getName());

            if (!$this->fixtureHelper->getYamlFile($reflectionClass)['fileExists']) {
                continue;
            }

            $associations = [];
            foreach ($meta->getAssociationNames() as $fieldName) {
                $mapping        = $this->fixtureHelper->getAssociationMapping($meta, $fieldName);
                $joinColumn     = $mapping['joinColumns'][0] ?? [];
                $joinColumnName = is_string($joinColumn['name'] ?? null) ? $joinColumn['name'] : $this->fixtureHelper->camelToSnakeCase($fieldName) . '_id';

                $associations[$fieldName] = [
                    'columnName'   => ($joinColumn['quoted'] ?? false) === true ? $platform->quoteIdentifier($joinColumnName) : $joinColumnName,
                    'fields'       => $this->fixtureHelper->getFields($reflectionClass, $fieldName),
                    'nullable'     => $this->fixtureHelper->isAssociationNullable($reflectionClass, $fieldName, $mapping['joinColumns']),
                    'type'         => $this->fixtureHelper->getTypeAssociation($mapping['type']),
                    'targetEntity' => $meta->getAssociationTargetClass($fieldName),
                ];

                if ($this->fixtureHelper->isAssociationUnique($reflectionClass, $fieldName, $mapping['joinColumns'])) {
                    $uniqueColumns[$meta->getTableName() . '.' . $fieldName] = [];
                }
            }

            $columns = [];
            foreach ($meta->getFieldNames() as $fieldName) {
                $fieldMapping = $this->fixtureHelper->getFieldMapping($meta, $fieldName);

                $columns[$fieldName] = [
                    'columnName'     => $quoteStrategy->getColumnName($fieldName, $meta, $platform),
                    'fields'         => $this->fixtureHelper->getFields($reflectionClass, $fieldName),
                    'generatedValue' => $this->fixtureHelper->isGeneratedValue($meta->getName(), $fieldName),
                    'length'         => is_int($fieldMapping['length'] ?? null) ? $fieldMapping['length'] : null,
                    'nullable'       => (bool) ($fieldMapping['nullable'] ?? false),
                    'precision'      => is_int($fieldMapping['precision'] ?? null) ? $fieldMapping['precision'] : null,
                    'scale'          => is_int($fieldMapping['scale'] ?? null) ? $fieldMapping['scale'] : null,
                    'type'           => is_string($fieldMapping['type'] ?? null) ? $fieldMapping['type'] : 'string',
                ];

                if ($fieldMapping['unique'] ?? false) {
                    $uniqueColumns[$meta->getTableName() . '.' . $fieldName] = [];
                }
            }

            $entities[$reflectionClass->getShortName()] = [
                'associations' => $associations,
                'columns'      => $columns,
                'name'         => $reflectionClass->getName(),
                'records'      => $this->fixtureHelper->getRecords($reflectionClass),
                'order'        => $this->fixtureHelper->getOrder($reflectionClass),
                'table'        => $quoteStrategy->getTableName($meta, $platform),
            ];
        }

        $entities = array_filter($entities, static fn (array $item): bool => $item['order'] !== null);

        usort($entities, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        $manyToOne = $this->fixtureHelper->getTypeAssociation(ClassMetadata::MANY_TO_ONE);

        foreach ($entities as $entity) {
            $output->writeln(['Add random fixtures for table "' . $entity['table'] . '"']);

            $associations = [];
            foreach ($entity['associations'] as $key => $association) {
                $options = $this->readFieldOptions($association['fields']);

                if (!$options['ignore']) {
                    $association['fields']   = $options['fields'];
                    $association['nullable'] = $options['nullable'] ?? $association['nullable'];
                    $associations[$key]      = $association;
                }
            }

            $columns = [];
            foreach ($entity['columns'] as $key => $column) {
                $options = $this->readFieldOptions($column['fields']);

                if (!$options['ignore']) {
                    $column['fields']   = $options['fields'];
                    $column['nullable'] = $options['nullable'] ?? $column['nullable'];
                    $columns[$key]      = $column;
                }
            }

            /** @var array<int, array<int, mixed>> $datas */
            $datas = [[]];

            foreach ($associations as $association) {
                if ($association['type'] === $manyToOne) {
                    $datas[0][] = $association['columnName'];
                }
            }

            foreach ($columns as $column) {
                $datas[0][] = $column['columnName'];
            }

            if ($entity['records'] >= 1) {
                for ($i = 1; $i <= $entity['records']; ++$i) {
                    $datas[$i] = [];

                    foreach ($associations as $keyA => $association) {
                        if ($association['type'] === $manyToOne) {
                            $totalNumberEntity = $this->fixtureHelper->getTotalNumberOfEntity($entities, $association['targetEntity']);

                            $datas[$i][] = $this->generateAssociationValue($association, (int) $totalNumberEntity, $keyA, $entity['table'] . '.' . $keyA, $uniqueColumns);
                        }
                    }

                    foreach ($columns as $keyC => $column) {
                        $datas[$i][] = $this->generateValue($column, $faker, $keyC, $entity['table'] . '.' . $keyC, $i, $uniqueColumns);
                    }
                }

                $this->fixtureHelper->insertFixtures($output, $entity['table'], $datas);
                $this->fixtureHelper->synchronizeIdentifierSequence($entity['name']);

                $output->writeln(['']);
                $output->writeln(['Add random fixtures for table "' . $entity['table'] . '" finished']);
            }
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<int, Field> $fields
     *
     * @return array{ignore: bool, nullable: bool|null, fields: array<int, Field>}
     */
    private function readFieldOptions(array $fields): array
    {
        $nullable = null;

        foreach ($fields as $index => $field) {
            if ($field['nameFaker'] === 'ignore' && ($field['parameters']['ignore'] ?? null) === true) {
                return ['ignore' => true, 'nullable' => null, 'fields' => []];
            }

            if ($field['nameFaker'] === 'nullable' && isset($field['parameters']['nullable'])) {
                $nullable = (bool) $field['parameters']['nullable'];
                unset($fields[$index]);
            }
        }

        return ['ignore' => false, 'nullable' => $nullable, 'fields' => $fields];
    }

    /**
     * @param Association                $association
     * @param array<string, list<mixed>> $uniqueColumns
     */
    private function generateAssociationValue(array $association, int $totalNumberEntity, string $keyA, string $uniqueKey, array &$uniqueColumns): ?int
    {
        if ($totalNumberEntity < 1 || ($association['nullable'] && mt_rand(0, 1))) {
            return null;
        }

        if (!isset($uniqueColumns[$uniqueKey])) {
            return mt_rand(1, $totalNumberEntity);
        }

        $used      = $uniqueColumns[$uniqueKey];
        $available = array_values(array_filter(range(1, $totalNumberEntity), static fn (int $id): bool => !in_array($id, $used, true)));

        if ($available === []) {
            if ($association['nullable']) {
                return null;
            }

            throw new RuntimeException('Impossible de générer des fixtures car la relation ' . $keyA . ' est unique et il n\'y a pas assez de lignes dans l\'entité liée');
        }

        $id = $available[array_rand($available)];

        $uniqueColumns[$uniqueKey][] = $id;

        return $id;
    }

    /**
     * @param Column                     $column
     * @param array<string, list<mixed>> $uniqueColumns
     */
    private function generateValue(array $column, Generator $faker, string $keyC, string $uniqueKey, int $i, array &$uniqueColumns): mixed
    {
        if ($column['generatedValue']) {
            return $i;
        }

        if ($column['fields'] === []) {
            return $this->getData($column, $faker, $keyC, $uniqueKey, $uniqueColumns);
        }

        $parameters = [];
        $data       = '';

        foreach ($column['fields'] as $field) {
            foreach ($field['parameters'] as $parameter) {
                if ($parameter instanceof DateTimeImmutable) {
                    $parameter = (new DateTime())->diff($parameter)->format('%R%a') . ' days';
                }
                $parameters[] = $parameter;
            }

            if ($field['name'] !== '') {
                $fieldFaker = $faker;

                if (preg_match('~[\\\\/]Locales[\\\\/]([^\\\\/]+)~', $field['name'], $matches)) {
                    $fieldFaker = Factory::create($matches[1]);
                }

                $data = $this->getData($column, $fieldFaker, $keyC, $uniqueKey, $uniqueColumns, $field, $parameters);
            }
        }

        return $data;
    }

    /**
     * @param Column                     $column
     * @param array<string, list<mixed>> $uniqueColumns
     * @param Field|null                 $field
     * @param list<mixed>                $parameters
     */
    private function getData(array $column, Generator $faker, string $keyC, string $uniqueKey, array &$uniqueColumns, ?array $field = null, array $parameters = []): mixed
    {
        $generate = function () use ($column, $faker, $field, $parameters): mixed {
            if ($column['nullable'] && mt_rand(0, 1)) {
                return null;
            }

            if ($field !== null) {
                return $faker->{$field['nameFaker']}(...$parameters);
            }

            return $this->fixtureHelper->getRandomFaker($column['type'], $column['length'], $column['precision'], $column['scale']);
        };

        $data = $generate();

        if (!isset($uniqueColumns[$uniqueKey])) {
            return $data;
        }

        $attempts = 0;

        while ($data !== null && in_array($data, $uniqueColumns[$uniqueKey])) {
            if (++$attempts >= 10) {
                throw new RuntimeException('Impossible de générer des fixtures car la colonne ' . $keyC . ' est unique et le système n\'arrive pas à attribuer une valeur différente sur chaque ligne');
            }

            $data = $generate();
        }

        if ($data !== null) {
            $uniqueColumns[$uniqueKey][] = $data;
        }

        return $data;
    }
}
