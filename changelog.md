Changelog RandomFakerBundle
===========================

## Non publié

+ Compatibilité PHP 8.6, vérifiée par l'intégration continue

## 1.0.1 (2026-12-28)

- Extension du composant DependencyInjection au lieu de celle de HttpKernel

## 1.0.0 (2026-12-13)

+ Compatibilité PHP 8.1 à 8.5, Symfony 5.4, 6.4, 7.4 et 8.x, Doctrine ORM 2 et 3
+ Compatibilité MySQL / MariaDB, PostgreSQL et SQLite (insertion directe via DBAL, sans fichier CSV)
+ Locale Faker configurable via `random_faker.locale`
+ Formateurs propres à une locale prioritaires sur leur version générique
+ Lecture du YAML une seule fois par entité, avec validation
+ Tests PHPUnit, PHPStan niveau max, PHP-CS-Fixer, Rector et intégration continue
- Suppression des classes d'annotations et des dépendances `doctrine/annotations` (abandonnée), `phpoffice/phpspreadsheet` et `doctrine/doctrine-bundle` (à fournir par le projet)
- Nom de la commande `fixtures:random`
- Contrôle d'unicité des colonnes et des relations ManyToOne
- Noms de tables et de colonnes lus dans le mapping Doctrine
- Génération des booléens, décimaux, chaînes courtes et colonnes binary / blob
- Arrêt avec un code d'échec au lieu d'un `exit`
- Séquences PostgreSQL recalées après insertion, pour que l'application puisse créer des enregistrements ensuite

## 0.0.1 ()

+ Lancement du bundle (en mode test)
