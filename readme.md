Flexsys Model
=============

[![Tests](https://github.com/flexsyscz/model/actions/workflows/tests.yml/badge.svg)](https://github.com/flexsyscz/model/actions/workflows/tests.yml)

Base classes for the model layer of [Nette](https://nette.org) applications over [Nextras ORM](https://nextras.org/orm):

- entity with automatic `createdAt` / `updatedAt` and creation from an array of values
- facade with its repository found by the naming convention
- property wrappers storing JSON and serialized arrays

See [CHANGELOG](CHANGELOG.md) for the list of changes.


Requirements
------------

- PHP 8.1 – 8.4
- Nextras ORM 5
- tested on MariaDB 10.6 – 11.8, MySQL 8.0 – 9 and PostgreSQL 14 – 18


Installation
------------

```shell
composer require flexsyscz/model
```


Entity
------

Extend `Flexsyscz\Model\Entity` instead of `Nextras\Orm\Entity\Entity`:

```php
use Flexsyscz\Model\Entity;
use Nextras\Dbal\Utils\DateTimeImmutable;

/**
 * @property int                    $id         {primary}
 * @property string                 $title
 * @property DateTimeImmutable      $createdAt
 * @property DateTimeImmutable|null $updatedAt
 */
final class Article extends Entity
{
}
```

- `createdAt` is set when the entity is created and `updatedAt` before each update, both by `Flexsyscz\DateTime\DateTimeProvider::now()`. Entities without these properties are not affected. If you override `onCreate()` or `onBeforeUpdate()`, call the parent method.
- `Article::fromValues(['title' => 'Hello'])` creates the entity and sets the values.
- The entity implements `Nette\Security\Resource`, its resource ID is the class name, so it can be passed to `Nette\Security\User::isAllowed()` directly.


Facade
------

The facade groups the operations over one entity. `getRepository()` finds the repository of the facade by replacing the suffix `Facade` by `Repository` in the class name, so `App\Model\Articles\ArticlesFacade` uses `App\Model\Articles\ArticlesRepository`. The input data are passed as an object implementing `Flexsyscz\Model\Values`.

```php
use Flexsyscz\Model\Facade;
use Flexsyscz\Model\Values;
use Nextras\Orm\Entity\IEntity;

final class ArticleValues implements Values
{
	public function __construct(
		public readonly string $title,
	) {
	}
}


/**
 * @extends Facade<Article>
 */
final class ArticlesFacade extends Facade
{
	/**
	 * @param ArticleValues $values
	 */
	public function create(Values $values): Article
	{
		$article = Article::fromValues(['title' => $values->title]);
		$this->getRepository()->persist($article);
		return $article;
	}


	/**
	 * @param Article $entity
	 * @param ArticleValues $values
	 */
	public function update(IEntity $entity, Values $values): void
	{
		$entity->title = $values->title;
		$this->getRepository()->persist($entity);
	}


	/**
	 * @param Article $entity
	 */
	public function delete(IEntity $entity): void
	{
		$this->getRepository()->remove($entity);
	}
}
```

Changes are written by `$facade->flush()`. `Flexsyscz\Model\Users\User` and `Users\UsersFacade` are base classes for users, used by `flexsyscz/security`.


Property wrappers
-----------------

```php
/**
 * @property \stdClass  $settings  {wrapper \Flexsyscz\Model\Wrappers\JsonWrapper}
 * @property array      $metadata  {wrapper \Flexsyscz\Model\Wrappers\SerializationWrapper}
 */
```

- `JsonWrapper` stores any value except `null` as JSON (arrays, objects, `JsonSerializable`, scalars; a string is stored as a JSON string). Objects are read back as `stdClass`. The value is immutable: to change it, assign a new value (e.g. a modified `clone`).
- `SerializationWrapper` stores an array by `serialize()`. Objects are never restored when reading, they become `__PHP_Incomplete_Class`, so data in the database cannot create instances of your classes. Invalid data are read as `null`.
- `EnumWrapper` is deprecated: Nextras ORM 5 maps backed enums natively, just declare the enum type and remove the wrapper.


Deprecated
----------

`Flexsyscz\Model\ConsistencyChecker\Checker` will be removed in 3.0. It compares only columns of MySQL/MariaDB databases. Use `bin/deploy/db-checker.sh` of `flexsyscz/framework` instead.


Development
-----------

The tests need databases, `compose.yaml` starts MariaDB, MySQL and PostgreSQL in Docker:

```shell
docker compose up -d --wait
DB=mariadb vendor/bin/tester tests -C    # DB=mariadb (default), mysql or pgsql
vendor/bin/phpstan analyse
```

Other database versions can be started by `MARIADB_VERSION`, `MYSQL_VERSION` or `POSTGRES_VERSION`, e.g. `MARIADB_VERSION=10.6 docker compose up -d --wait --force-recreate mariadb`.
