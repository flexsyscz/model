<?php declare(strict_types=1);

namespace Tests\Resources\Users;

use Flexsyscz\Model\Facade;
use Flexsyscz\Model\Values;
use Nextras\Orm\Entity\IEntity;


/**
 * @extends Facade<User>
 */
final class UsersFacade extends Facade
{
	/**
	 * @param UserValues $values
	 */
	public function create(Values $values): User
	{
		$user = new User;
		$user->username = $values->username;
		$user->password = $values->password;
		$user->type = $values->type;
		$user->profile = new \stdClass;
		$user->metadata = [];

		$this->getRepository()->persist($user);
		return $user;
	}


	/**
	 * @param User $entity
	 * @param UserValues $values
	 */
	public function update(IEntity $entity, Values $values): void
	{
		$entity->password = $values->password;
		$entity->type = $values->type;
		$this->getRepository()->persist($entity);
	}


	/**
	 * @param User $entity
	 */
	public function delete(IEntity $entity): void
	{
		$this->getRepository()->remove($entity);
	}


	/**
	 * @return User[]
	 */
	public function getAllUsers(): array
	{
		return $this->getRepository()->findAll()->fetchAll();
	}
}
