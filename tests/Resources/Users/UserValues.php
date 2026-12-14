<?php declare(strict_types=1);

namespace Tests\Resources\Users;

use Flexsyscz\Model\Values;


final class UserValues implements Values
{
	public function __construct(
		public readonly string $username,
		public readonly string $password,
		public readonly UserType $type = UserType::User,
	) {
	}
}
