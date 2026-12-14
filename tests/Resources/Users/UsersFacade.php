<?php declare(strict_types=1);

namespace Tests\Resources\Users;

use Flexsyscz\Model\Facade;
use Flexsyscz\Model\Values;
use Nextras;


/**
 * @extends Facade<User>
 */
final class UsersFacade extends Facade
{
	public function create(Values $values): Nextras\Orm\Entity\IEntity
	{
		$entity = new User;

		$this->getRepository()->persist($entity);
		return $entity;
	}


	public function update(Nextras\Orm\Entity\IEntity $entity, Values $values): void
	{
		if ($entity instanceof User) {
			$this->getRepository()->persist($entity);
		}
	}


	public function delete(Nextras\Orm\Entity\IEntity $entity): void
	{
		if ($entity instanceof User) {
			$this->getRepository()->remove($entity);
		}
	}


	/**
	 * @return User[]
	 */
	public function getAllUsers(): array
	{
		return $this->getRepository()->findAll()->fetchAll();
	}
}
