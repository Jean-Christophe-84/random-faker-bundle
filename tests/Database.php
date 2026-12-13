<?php

declare(strict_types=1);

namespace RandomFakerBundle\Tests;

use Composer\InstalledVersions;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;

final class Database
{
    public static function url(): string
    {
        $url = getenv('DATABASE_URL');

        return is_string($url) && $url !== '' ? $url : 'sqlite:///:memory:';
    }

    public static function createEntityManager(string $fixtureDirectory): EntityManagerInterface
    {
        $config = ORMSetup::createAttributeMetadataConfiguration([__DIR__ . '/Fixtures/' . $fixtureDirectory], true);

        if (PHP_VERSION_ID >= 80400 && version_compare((string) InstalledVersions::getVersion('doctrine/orm'), '3.5', '>=')) {
            $config->enableNativeLazyObjects(true);
        }

        $parser     = new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'sqlite' => 'pdo_sqlite']);
        $connection = DriverManager::getConnection($parser->parse(self::url()), $config);

        $entityManager = new EntityManager($connection, $config);

        self::resetSchema($entityManager);

        return $entityManager;
    }

    public static function resetSchema(EntityManagerInterface $entityManager): void
    {
        $metadata   = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public static function count(EntityManagerInterface $entityManager, string $sql): int
    {
        $value = $entityManager->getConnection()->fetchOne($sql);

        return is_numeric($value) ? (int) $value : 0;
    }
}
