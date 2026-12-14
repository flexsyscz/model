<?php declare(strict_types=1);

namespace Tests\Resources\Users;

use Nextras\Dbal\Connection;
use Nextras\Orm\Mapper;
use RuntimeException;


/**
 * @extends Mapper\Dbal\DbalMapper<User>
 */
final class UsersMapper extends Mapper\Dbal\DbalMapper
{
	/**
	 * Recreates the table from tests/config/setup.<platform>.sql.
	 */
	public function refresh(): void
	{
		$file = __DIR__ . '/../../config/setup.' . $this->connection->getPlatform()->getName() . '.sql';
		$content = file_get_contents($file);
		if ($content === false) {
			throw new RuntimeException("Cannot read '$file'.");
		}

		$this->connection->transactional(function (Connection $connection) use ($content): void {
			foreach (explode(";\n", $content) as $sql) {
				if (trim($sql) !== '') {
					// native query: the SQL file contains no DBAL modifiers
					$connection->getDriver()->query($sql);
				}
			}
		});
	}
}
