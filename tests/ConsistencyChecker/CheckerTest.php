<?php declare(strict_types=1);

namespace Tests\ConsistencyChecker;

use Flexsyscz\Model\ConsistencyChecker\Checker;
use Tester\Assert;
use Tester\Environment;
use Tester\TestCase;
use Tests\Resources\Database;
use Tests\Resources\Orm;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class CheckerTest extends TestCase
{
	private Checker $checker;


	public function setUp(): void
	{
		if (Database::getPlatform() === 'pgsql') {
			Environment::skip('ConsistencyChecker supports MySQL and MariaDB only (reads vendor-specific column metadata).');
		}

		$container = Database::createContainer();
		$container->getByType(Orm::class)->users->refresh();
		$this->checker = $container->getByType(Checker::class);
	}


	public function testSameStructure(): void
	{
		$report = $this->checker->report();
		Assert::true(isset($report['users']['username']));

		Assert::true($this->checker->check($report));
		Assert::same([], $this->checker->getErrors());
	}


	public function testMissingColumn(): void
	{
		$remote = $this->checker->report();
		unset($remote['users']['username']);

		Assert::false($this->checker->check($remote));
		Assert::count(1, (array) $this->checker->getErrors());
	}
}


(new CheckerTest)->run();
