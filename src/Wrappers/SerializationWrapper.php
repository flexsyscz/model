<?php declare(strict_types=1);

namespace Flexsyscz\Model\Wrappers;

use Nextras\Orm\Entity\ImmutableValuePropertyWrapper;


/**
 * Stores an array serialized by serialize(). Objects are never restored when reading (they become
 * __PHP_Incomplete_Class), so data from the database cannot create instances of application classes.
 */
class SerializationWrapper extends ImmutableValuePropertyWrapper
{
	/**
	 * @param array<mixed>|null $value
	 */
	public function convertToRawValue($value): ?string
	{
		return is_array($value) ? serialize($value) : null;
	}


	/**
	 * @return array<mixed>|null
	 */
	public function convertFromRawValue($value): ?array
	{
		$result = is_string($value)
			? @unserialize($value, ['allowed_classes' => false]) // @ - invalid data returns null
			: null;
		return is_array($result) ? $result : null;
	}
}
