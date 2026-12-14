<?php declare(strict_types=1);

namespace Tests\Wrappers;

use Flexsyscz\Model\InvalidArgumentException;
use JsonSerializable;
use LogicException;
use Nextras\Dbal\Connection;
use Nextras\Orm\Exception\NullValueException;
use stdClass;
use Tester\Assert;
use Tester\TestCase;
use Tests\Resources\Database;
use Tests\Resources\Orm;
use Tests\Resources\Users\Payload;
use Tests\Resources\Users\User;
use Tests\Resources\Users\UserLevel;
use Tests\Resources\Users\UserType;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class WrappersTest extends TestCase
{
	private Orm $orm;
	private Connection $connection;


	public function setUp(): void
	{
		$container = Database::createContainer();
		$this->orm = $container->getByType(Orm::class);
		$this->connection = $container->getByType(Connection::class);
		$this->orm->users->refresh();
	}


	public function testJsonKeepsObjectsOnWrite(): void
	{
		$user = $this->getUser();
		$profile = clone $user->profile;
		$profile->color = 'red';
		$user->profile = $profile;
		$this->orm->users->persistAndFlush($user);
		$this->orm->clear();

		$profile = $this->getUser()->profile;
		Assert::same('red', $profile->color);
		Assert::same([1, 2, 3], $profile->array);
		Assert::equal((object) ['a' => 'b', 'c' => 'd'], $profile->object);
	}


	public function testJsonEncodesJsonSerializable(): void
	{
		$user = $this->getUser();
		$user->setValue('profile', new class implements JsonSerializable {
			public function jsonSerialize(): mixed
			{
				return ['color' => 'blue'];
			}
		});
		$this->orm->users->persistAndFlush($user);

		Assert::same('{"color":"blue"}', $this->getRawValue('profile'));
	}


	public function testJsonEncodesStringAsJsonString(): void
	{
		$user = $this->getUser();
		$user->setValue('profile', 'Hello');
		$this->orm->users->persistAndFlush($user);
		$this->orm->clear();

		Assert::same('"Hello"', $this->getRawValue('profile'));
		Assert::same('Hello', $this->getUser()->getValue('profile'));
	}


	public function testSerializationRoundTrip(): void
	{
		$user = $this->getUser();
		$user->metadata = ['photo' => 'a.jpg', 'tags' => [1, 2]];
		$this->orm->users->persistAndFlush($user);
		$this->orm->clear();

		Assert::same(['photo' => 'a.jpg', 'tags' => [1, 2]], $this->getUser()->metadata);
	}


	public function testSerializationDoesNotRestoreObjects(): void
	{
		$this->connection->query('UPDATE [users] SET [metadata] = %s', serialize(['payload' => new Payload]));
		Payload::$wokenUp = false;

		$metadata = $this->getUser()->metadata;
		Assert::type(\__PHP_Incomplete_Class::class, $metadata['payload']);
		Assert::false(Payload::$wokenUp);
	}


	public function testSerializationInvalidDataReturnsNull(): void
	{
		$this->connection->query('UPDATE [users] SET [metadata] = %s', 'not serialized');
		Assert::null($this->getUser()->getValue('metadata'));
	}


	public function testEnumNullableIntBacked(): void
	{
		$user = $this->getUser();
		Assert::null($user->level);

		$user->level = UserLevel::Expert;
		$this->orm->users->persistAndFlush($user);
		$this->orm->clear();

		// the column is varchar, the value comes back as a numeric string
		Assert::same('2', (string) $this->getRawValue('level'));
		$user = $this->getUser();
		Assert::same(UserLevel::Expert, $user->level);

		$user->level = null;
		$this->orm->users->persistAndFlush($user);
		$this->orm->clear();
		Assert::null($this->getUser()->level);
	}


	public function testEnumRejectsInvalidValue(): void
	{
		$user = $this->getUser();
		Assert::exception(
			fn() => $user->setValue('type', 'manager'),
			InvalidArgumentException::class,
			'Value of Tests\Resources\Users\User::$type must be of type Tests\Resources\Users\UserType, string given.',
		);
		Assert::exception(
			fn() => $user->setValue('type', UserLevel::Expert),
			InvalidArgumentException::class,
		);
		Assert::exception(
			fn() => $user->setValue('type', null),
			NullValueException::class,
		);
		Assert::same(UserType::Manager, $user->type);
	}


	private function getUser(): User
	{
		$user = $this->orm->users->getBy(['username' => 'john.doe']);
		if ($user === null) {
			throw new LogicException('User john.doe not found.');
		}

		return $user;
	}


	private function getRawValue(string $column): mixed
	{
		return $this->connection->query('SELECT %column FROM [users] WHERE [username] = %s', $column, 'john.doe')->fetchField();
	}
}


(new WrappersTest)->run();
