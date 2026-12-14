<?php declare(strict_types=1);

namespace Tests\Resources\Users;


/**
 * Must never be restored from the database by SerializationWrapper.
 */
final class Payload
{
	public static bool $wokenUp = false;


	public function __wakeup(): void
	{
		self::$wokenUp = true;
	}
}
