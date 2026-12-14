<?php declare(strict_types=1);

namespace Tests\Resources\Tags;

use Nextras\Orm\Repository\Repository;


/**
 * @extends Repository<Tag>
 */
final class TagsRepository extends Repository
{
	/**
	 * @return list<class-string<Tag>>
	 */
	public static function getEntityClassNames(): array
	{
		return [Tag::class];
	}
}
