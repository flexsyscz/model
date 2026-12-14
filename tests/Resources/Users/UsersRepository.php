<?php declare(strict_types=1);

namespace Tests\Resources\Users;

use Nextras\Orm\Repository\Repository;


/**
 * @extends Repository<User>
 * @method void refresh()
 */
final class UsersRepository extends Repository
{
	/**
	 * @return list<class-string<User>>
	 */
	public static function getEntityClassNames(): array
	{
		return [User::class];
	}
}
