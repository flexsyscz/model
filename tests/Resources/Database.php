<?php declare(strict_types=1);

namespace Tests\Resources;

use Nette;
use Tester\Environment;


/**
 * Test database selected by the environment variable DB (mariadb, mysql, pgsql), see compose.yaml.
 */
final class Database
{
	public const Platforms = ['mariadb', 'mysql', 'pgsql'];
	public const DefaultPlatform = 'mariadb';


	public static function getPlatform(): string
	{
		$platform = getenv('DB');
		if ($platform === false || $platform === '') {
			return self::DefaultPlatform;
		}

		if (!in_array($platform, self::Platforms, true)) {
			throw new \LogicException(sprintf("Unknown test database '%s', use one of: %s.", $platform, implode(', ', self::Platforms)));
		}

		return $platform;
	}


	/**
	 * Creates the DI container connected to the test database. The database is locked for the whole test process,
	 * because the tests recreate its tables and Tester runs them in parallel.
	 */
	public static function createContainer(): Nette\DI\Container
	{
		$platform = self::getPlatform();
		$tempDir = __DIR__ . '/../temp';
		Nette\Utils\FileSystem::createDir($tempDir);
		Environment::lock('database-' . $platform, $tempDir);

		$configDir = __DIR__ . '/../config';
		$configurator = new Nette\Bootstrap\Configurator;
		// only the extensions the tests need, e.g. 'security' of older nette/security requires nette/http
		$configurator->defaultExtensions = array_intersect_key(
			$configurator->defaultExtensions,
			array_flip(['php', 'constants', 'extensions', 'decorator', 'cache', 'database', 'di']),
		);
		$configurator->setTempDirectory($tempDir);
		$configurator->addConfig($configDir . '/dbal.neon');
		$configurator->addConfig($configDir . "/databases/$platform.neon");
		if (is_file($local = $configDir . "/databases/$platform.local.neon")) {
			$configurator->addConfig($local);
		}

		return $configurator->createContainer();
	}
}
