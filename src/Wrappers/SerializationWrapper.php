<?php declare(strict_types=1);

namespace Flexsyscz\Model\Wrappers;

use Nextras\Orm\Entity\ImmutableValuePropertyWrapper;


class SerializationWrapper extends ImmutableValuePropertyWrapper
{
	/**
	 * @param array<mixed>|null $value
	 */
	public function convertToRawValue($value): ?string
	{
		return is_array($value) ? @serialize($value) : null; // @ - kept from 2.0, serializing an array emits no warnings
	}


	/**
	 * @param mixed $value
	 * @return array<mixed>|null
	 */
	public function convertFromRawValue($value): ?array
	{
		$result = is_string($value) ? @unserialize($value) : null; // @ - invalid data returns null
		return is_array($result) ? $result : null;
	}
}
