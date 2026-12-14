<?php declare(strict_types=1);

namespace Flexsyscz\Model\Wrappers;

use BackedEnum;
use Flexsyscz\Model\InvalidArgumentException;
use Nextras\Orm\Entity\ImmutableValuePropertyWrapper;
use Nextras\Orm\Entity\Reflection\PropertyMetadata;
use Nextras\Orm\Exception\NullValueException;
use ReflectionEnum;


/**
 * @deprecated Nextras ORM 5 supports backed enums natively, just remove the {wrapper EnumWrapper} modifier.
 */
class EnumWrapper extends ImmutableValuePropertyWrapper
{
	/** @var class-string<BackedEnum> */
	private string $enumClass;

	private bool $intBacked;


	public function __construct(PropertyMetadata $propertyMetadata)
	{
		parent::__construct($propertyMetadata);

		if (count($propertyMetadata->types) !== 1) {
			throw new InvalidArgumentException('Invalid count of types.');
		}

		$enumClass = (string) key($propertyMetadata->types);
		if (!is_subclass_of($enumClass, BackedEnum::class)) {
			throw new InvalidArgumentException(sprintf('Class %s not found or it is not a backed enum.', $enumClass));
		}

		$this->enumClass = $enumClass;
		$this->intBacked = (string) (new ReflectionEnum($enumClass))->getBackingType() === 'int';
	}


	public function setInjectedValue($value): bool
	{
		if ($value === null && !$this->propertyMetadata->isNullable) {
			throw new NullValueException($this->propertyMetadata);
		}

		if ($value !== null && !$value instanceof $this->enumClass) {
			throw new InvalidArgumentException(sprintf(
				'Value of %s::$%s must be of type %s, %s given.',
				$this->propertyMetadata->containerClassname,
				$this->propertyMetadata->name,
				$this->enumClass,
				get_debug_type($value),
			));
		}

		return parent::setInjectedValue($value);
	}


	public function convertToRawValue($value): int|string|null
	{
		return $value instanceof BackedEnum ? $value->value : null;
	}


	/**
	 * @param int|string|null $value
	 */
	public function convertFromRawValue($value): ?BackedEnum
	{
		if ($value === null) {
			return null;
		}

		if ($this->intBacked && is_string($value) && is_numeric($value)) {
			$value = (int) $value;
		} elseif (!$this->intBacked && is_int($value)) {
			$value = (string) $value;
		}

		return $this->enumClass::from($value);
	}
}
