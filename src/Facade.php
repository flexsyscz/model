<?php declare(strict_types=1);

namespace Flexsyscz\Model;

use Nextras;


/**
 * @template E of Nextras\Orm\Entity\IEntity
 */
abstract class Facade
{
	protected Nextras\Orm\Model\Model $orm;


	public function __construct(Nextras\Orm\Model\Model $orm)
	{
		$this->orm = $orm;
	}


	/**
	 * @return Nextras\Orm\Repository\IRepository<E>
	 */
	public function getRepository(): Nextras\Orm\Repository\IRepository
	{
		/** @var class-string<Nextras\Orm\Repository\IRepository<E>> $className */
		$className = (string) preg_replace('#Facade$#', 'Repository', static::class);
		if (!class_exists($className)) {
			throw new InvalidArgumentException("Repository '$className' does not exist.");
		}

		return $this->orm->getRepository($className);
	}


	public function flush(): void
	{
		$this->orm->flush();
	}


	/**
	 * @return E
	 */
	abstract public function create(Values $values): Nextras\Orm\Entity\IEntity;


	/**
	 * @param E $entity
	 */
	abstract public function update(Nextras\Orm\Entity\IEntity $entity, Values $values): void;


	/**
	 * @param E $entity
	 */
	abstract public function delete(Nextras\Orm\Entity\IEntity $entity): void;
}
