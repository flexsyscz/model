<?php declare(strict_types=1);

namespace Flexsyscz\Model\Wrappers;

use Nette;
use Nextras\Orm\Entity\ImmutableValuePropertyWrapper;


/**
 * Stores the value as JSON. Objects are read back as stdClass.
 */
class JsonWrapper extends ImmutableValuePropertyWrapper
{
	/**
	 * Encodes any value except null, a string is stored as a JSON string.
	 * @throws Nette\Utils\JsonException
	 */
	public function convertToRawValue($value): ?string
	{
		return $value === null ? null : Nette\Utils\Json::encode($value);
	}


	/**
	 * @param string|null $value
	 * @throws Nette\Utils\JsonException
	 */
	public function convertFromRawValue($value): mixed
	{
		return is_string($value) ? Nette\Utils\Json::decode($value) : null;
	}
}
