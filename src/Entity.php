<?php declare(strict_types=1);

namespace Flexsyscz\Model;

use Flexsyscz\DateTime\DateTimeProvider;
use Nette\Security\Resource;
use Nextras;


/**
 * Base entity. Properties createdAt and updatedAt, if the entity declares them, are set automatically.
 */
abstract class Entity extends Nextras\Orm\Entity\Entity implements Resource
{
	public function getResourceId(): string
	{
		return static::class;
	}


	/**
	 * @param array<string, mixed> $values
	 * @return static
	 */
	public static function fromValues(array $values): Nextras\Orm\Entity\IEntity
	{
		$entity = new (static::class);
		foreach ($values as $name => $value) {
			$entity->setValue($name, $value);
		}

		return $entity;
	}


	public function onCreate(): void
	{
		parent::onCreate();
		$this->setTimestamp('createdAt');
	}


	public function onBeforeUpdate(): void
	{
		parent::onBeforeUpdate();
		$this->setTimestamp('updatedAt');
	}


	private function setTimestamp(string $property): void
	{
		if ($this->getMetadata()->hasProperty($property)) {
			$this->setValue($property, DateTimeProvider::now());
		}
	}
}
