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
        $faker         = Factory::create($this->locale);
        $entities      = [];
        $uniqueColumns = [];
        $metaData      = $this->entityManager->getMetadataFactory()->getAllMetadata();

        usort($metaData, fn ($a, $b): int => strcmp($a->getName(), $b->getName()));

        foreach ($metaData as $meta) {
            $reflectionClass = new ReflectionClass($meta->getName());
            $yamlFile        = $this->fixtureHelper->getYamlFile($reflectionClass);

            if ($yamlFile['fileExists']) {
                $entities[$reflectionClass->getShortName()] = [
                    'associations' => [],
                    'columns'      => [],
                    'name'         => $reflectionClass->getName(),
                    'records'      => $this->fixtureHelper->getRecords($reflectionClass),
                    'order'        => $this->fixtureHelper->getOrder($reflectionClass),
                    'table'        => $meta->getTableName(),
                ];

                foreach ($meta->getAssociationNames() as $fieldName) {
                    $mapping = $this->fixtureHelper->getAssociationMapping($meta, $fieldName);

                    $joinColumnName = $mapping['joinColumns'][0]['name'] ?? null;

                    $entities[$reflectionClass->getShortName()]['associations'][$fieldName] = [
                        'columnName'   => is_string($joinColumnName) ? $joinColumnName : $this->fixtureHelper->camelToSnakeCase($fieldName) . '_id',
                        'fields'       => $this->fixtureHelper->getFields($reflectionClass, $fieldName),
                        'nullable'     => $this->fixtureHelper->isAssociationNullable($reflectionClass, $fieldName, $mapping['joinColumns']),
                        'type'         => $this->fixtureHelper->getTypeAssociation($mapping['type']),
                        'targetEntity' => $meta->getAssociationTargetClass($fieldName),
                    ];

                    if ($this->fixtureHelper->isAssociationUnique($reflectionClass, $fieldName, $mapping['joinColumns'])) {
                        $uniqueColumns[$meta->getTableName() . '.' . $fieldName] = [];
                    }
                }

                foreach ($meta->getFieldNames() as $fieldName) {
                    $fieldMapping = $this->fixtureHelper->getFieldMapping($meta, $fieldName);

                    $entities[$reflectionClass->getShortName()]['columns'][$fieldName] = [
                        'columnName'     => $meta->getColumnName($fieldName),
                        'fields'         => $this->fixtureHelper->getFields($reflectionClass, $fieldName),
                        'generatedValue' => $this->fixtureHelper->isGeneratedValue($meta->getName(), $fieldName),
                        'length'         => $fieldMapping['length'] ?? null,
                        'nullable'       => $fieldMapping['nullable'] ?? false,
                        'precision'      => $fieldMapping['precision'] ?? null,
                        'type'           => $fieldMapping['type'],
                    ];

                    if ($fieldMapping['unique'] ?? false) {
                        $uniqueColumns[$meta->getTableName() . '.' . $fieldName] = [];
                    }
                }
            }
        }

        $entities = array_filter($entities, fn (array $item): bool => $item['order'] !== null);

        usort($entities, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        foreach ($entities as $entity) {
            $output->writeln(['Add random fixtures for table "' . $entity['table'] . '"']);

            $datas = [];

            foreach ($entity['associations'] as $keyAS => $association) {
                foreach ($association['fields'] as $keyF => $field) {
                    if (isset($field['nameFaker']) && $field['nameFaker'] == 'ignore' && isset($field['parameters']['ignore'])
                        && $field['parameters']['ignore'] === true
                    ) {
                        unset($entity['associations'][$keyAS]);
                    }
                    if (isset($field['nameFaker']) && $field['nameFaker'] == 'nullable' && isset($field['parameters']['nullable'])) {
                        $entity['associations'][$keyAS]['nullable'] = $field['parameters']['nullable'];
                        unset($entity['associations'][$keyAS]['fields'][$keyF]);
                    }
                }
            }

            foreach ($entity['columns'] as $keyC => $column) {
                foreach ($column['fields'] as $keyA => $field) {
                    if (isset($field['nameFaker']) && $field['nameFaker'] == 'ignore' && isset($field['parameters']['ignore'])
                        && $field['parameters']['ignore'] === true
                    ) {
                        unset($entity['columns'][$keyC]);
                    }
                    if (isset($field['nameFaker']) && $field['nameFaker'] == 'nullable' && isset($field['parameters']['nullable'])) {
                        $entity['columns'][$keyC]['nullable'] = $field['parameters']['nullable'];
                        unset($entity['columns'][$keyC]['fields'][$keyA]);
                    }
                }
            }

            foreach ($entity['associations'] as $keyA => $association) {
                if ($association['type'] == $this->fixtureHelper->getTypeAssociation(ClassMetadata::MANY_TO_ONE)) {
                    $datas[0][] = $association['columnName'];
                }
            }

            foreach ($entity['columns'] as $keyC => $column) {
                $datas[0][] = $column['columnName'];
            }

            if ($entity['records'] >= 1) {
                for ($i = 1; $i <= $entity['records']; ++$i) {
                    foreach ($entity['associations'] as $association) {
                        if ($association['type'] == $this->fixtureHelper->getTypeAssociation(ClassMetadata::MANY_TO_ONE)) {
                            if ($totalNumberEntity = $this->fixtureHelper->getTotalNumberOfEntity($entities, $association['targetEntity'])) {
                                $datas[$i][] = $association['nullable'] && mt_rand(0, 1) ? null : mt_rand(1, $totalNumberEntity);
                            } else {
                                $datas[$i][] = null;
                            }
                        }
                    }

                    foreach ($entity['columns'] as $keyC => $column) {
                        $datas = $this->addDatas($column, $datas, $faker, $keyC, $entity['table'] . '.' . $keyC, $i, $uniqueColumns);
                    }
                }

                $this->fixtureHelper->insertFixtures($output, $entity['table'], $datas);

                $output->writeln(['']);
                $output->writeln(['Add random fixtures for table "' . $entity['table'] . '" finished']);
            }
        }

        return Command::SUCCESS;
    }

    private function addDatas(array $column, array $datas, Generator $faker, string $keyC, string $uniqueKey, int $i, array &$uniqueColumns): array
    {
        if ($column['generatedValue']) {
            $datas[$i][] = $i;
        } elseif (!empty($column['fields'])) {
            $parameters = [];
            $data       = '';

            foreach ($column['fields'] as $field) {
                if (!empty($field['parameters'])) {
                    foreach ($field['parameters'] as $parameter) {
                        if ($parameter instanceof DateTimeImmutable) {
                            $today     = new DateTime();
                            $interval  = $today->diff($parameter);
                            $parameter = $interval->format('%R%a') . ' days';
                        }
                        $parameters[] = $parameter;
                    }
                }

                if (!empty($field['name'])) {
                    $fieldFaker = $faker;

                    if (str_contains($field['name'], 'Locales') && preg_match('~[\\\\/]Locales[\\\\/]([^\\\\/]+)~', $field['name'], $matches)) {
                        $fieldFaker = Factory::create($matches[1]);
                    }

                    $data = $this->getData($column, $fieldFaker, $keyC, $uniqueKey, $uniqueColumns, $field, $parameters);
                }
            }

            $datas[$i][] = $data;
        } else {
            $datas[$i][] = $this->getData($column, $faker, $keyC, $uniqueKey, $uniqueColumns);
        }

        return $datas;
    }

    private function getData(array $column, Generator $faker, string $keyC, string $uniqueKey, array &$uniqueColumns, array $field = [], array $parameters = []): mixed
    {
        $generate = function () use ($column, $faker, $field, $parameters): mixed {
            if ($column['nullable'] && mt_rand(0, 1)) {
                return null;
            }

            if (!empty($field)) {
                return $faker->{$field['nameFaker']}(...$parameters);
            }

            return $this->fixtureHelper->getRandomFaker($column['type'], $column['length'], $column['precision']);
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
