<h1 align="center">
RandomFakerBundle
</h1>
<div align="center">

[![CI](https://github.com/Jean-Christophe-84/random-faker-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/Jean-Christophe-84/random-faker-bundle/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/jean-christophe-84/random-faker-bundle.svg)](https://packagist.org/packages/jean-christophe-84/random-faker-bundle)
[![PHP](https://img.shields.io/packagist/dependency-v/jean-christophe-84/random-faker-bundle/php.svg)](https://www.php.net/supported-versions.php)
[![Licence](https://img.shields.io/packagist/l/jean-christophe-84/random-faker-bundle.svg)](LICENSE)

</div>

# Bundle Symfony de fixtures aléatoires

Ce bundle remplit automatiquement la base de données de ton projet Symfony avec des données aléatoires générées par [FakerPHP](https://fakerphp.org/).

Il lit le mapping Doctrine de tes entités : chaque colonne reçoit une valeur adaptée à son type, sa longueur, sa précision et ses contraintes (`nullable`, `unique`). Un simple fichier YAML placé à côté de l'entité indique combien de lignes générer, dans quel ordre, et permet de choisir un formateur Faker précis pour un champ.

## Compatibilité

| | Versions |
|---|---|
| PHP | 8.1 à 8.5 |
| Symfony | 5.4, 6.4, 7.4 et 8.x |
| Doctrine ORM | 2.14+ et 3.x |
| Bases de données | MySQL / MariaDB, PostgreSQL, SQLite |

Chaque combinaison est vérifiée par l'intégration continue.

## Installation

```bash
composer require --dev jean-christophe-84/random-faker-bundle
```

Le bundle s'appuie sur Doctrine ORM : ton projet doit utiliser `doctrine/doctrine-bundle`.

Active le bundle dans `config/bundles.php` :

```php
return [
    // ...
    RandomFakerBundle\RandomFakerBundle::class => ['dev' => true, 'test' => true],
];
```

## Configuration

Aucune configuration n'est obligatoire. La locale de Faker se change dans `config/packages/random_faker.yaml` :

```yaml
random_faker:
    locale: fr_FR # valeur par défaut
```

## Utilisation

### 1. Décris les entités à remplir

Ajoute un fichier `.yaml` portant le même nom que l'entité, dans le même dossier :

```yaml
# src/Entity/Product.yaml
records: 10   # nombre de lignes à générer
order: 70     # ordre de génération (obligatoire, sinon l'entité est ignorée)
fields:
  name:                 # nom de la propriété dans l'entité
    name:               # formateur Faker à utiliser
  position:
    numberBetween:
      parameters:       # paramètres transmis au formateur, dans l'ordre
        min: 0
        max: 100
  extension:
    ignore:             # le champ n'est jamais rempli
      parameters:
        ignore: true
  slug:
    nullable:           # force le remplissage d'un champ nullable
      parameters:
        nullable: false
    slug:
```

- Une entité sans fichier YAML, ou sans `order`, n'est pas remplie.
- Les entités sont générées par `order` croissant. À ordre égal, l'ordre alphabétique des classes s'applique.
- Les paramètres d'un formateur sont transmis **dans l'ordre où ils sont écrits** : leurs noms servent seulement à la lisibilité.
- Un champ sans formateur est rempli selon son type Doctrine (`string`, `text`, `integer`, `smallint`, `bigint`, `boolean`, `decimal`, `float`, `date`, `datetime`, `time`, `json`, `guid`, `binary`…), en respectant sa longueur, sa précision et son échelle.
- Les identifiants générés (`#[ORM\GeneratedValue]`) sont numérotés automatiquement.

### 2. Lance la génération

```bash
php bin/console fixtures:random
```

Les lignes de chaque table sont insérées dans une transaction : en cas d'erreur, la table concernée reste vide et la commande s'arrête avec un code d'échec.

## Formateurs disponibles

Les formateurs utilisables sont ceux de FakerPHP qui ont une classe dans [`src/Attribute`](src/Attribute) (par exemple `name`, `sentence`, `email`, `isbn13`, `numberBetween`, `dateTimeBetween`…), classés comme dans la [documentation de FakerPHP](https://fakerphp.org/formatters/). Un formateur absent de cette liste est ignoré.

Les formateurs propres à une locale (`src/Attribute/Locales/fr_FR` : `siret`, `siren`, `nir`, `department`…) utilisent automatiquement cette locale.

## Points d'attention

**Contraintes d'unicité** : les colonnes et les relations `ManyToOne` marquées `unique` reçoivent des valeurs distinctes. Si le formateur ne peut pas en produire assez (par exemple un booléen unique sur plus de deux lignes), la commande s'arrête avec un message explicite. Les contraintes `UniqueEntity` de Symfony ne sont pas prises en compte.

**Relations** : seules les relations `ManyToOne` sont remplies. L'entité liée doit être générée avant, donc avoir un `order` inférieur : un `Produit` lié à un `Fournisseur` demande un `order` plus petit pour `Fournisseur`. Les relations `OneToOne` et `ManyToMany` sont à traiter à part.

**Identifiants** : les clés étrangères sont tirées entre 1 et le nombre de lignes générées pour l'entité liée. Le bundle suppose donc des identifiants auto-incrémentés et des tables vides au départ.

## Contribuer

Les issues et pull requests sont les bienvenues. Les outils de développement tournent dans Docker :

```bash
make                    # liste des cibles
make composer-install   # dépendances
make qa                 # validation Composer, audit, PHP-CS-Fixer, Rector, PHPStan et PHPUnit
```

Les tests utilisent SQLite par défaut. Pour MySQL ou PostgreSQL, définis `DATABASE_URL`.

## Licence

MIT, voir [LICENSE](LICENSE).
