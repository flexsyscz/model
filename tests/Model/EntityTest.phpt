<?php declare(strict_types=1);

namespace Tests\Model;

use LogicException;
use Tester\Assert;
use Tester\TestCase;
use Tests\Resources\Database;
use Tests\Resources\Orm;
use Tests\Resources\Tags\Tag;
use Tests\Resources\Users\User;
use Tests\Resources\Users\UsersFacade;
use Tests\Resources\Users\UsersRepository;
use Tests\Resources\Users\UserValues;
use Tests\Resources\Users\UserType;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class EntityTest extends TestCase
{
	private Orm $orm;


	public function setUp(): void
	{
		$this->orm = Database::createContainer()->getByType(Orm::class);
		$this->orm->users->refresh();
	}


	public function testEntityEnumWrapper(): void
	{
		Assert::same(UserType::Manager, $this->getUser('john.doe')->type);
	}


	public function testEntityJsonWrapper(): void
	{
		$profile = $this->getUser('john.doe')->profile;
		Assert::same([1, 2, 3], $profile->array);
		Assert::same('gold', $profile->color);
		Assert::true($profile->boolean);
		Assert::null($profile->null);
		Assert::same(123, $profile->number);
	}


	public function testEntitySerializationWrapper(): void
	{
		$metadata = $this->getUser('john.doe')->metadata;
		Assert::same('2020-10-28 12:04', $metadata['created']);
		Assert::same('2020-11-01 11:21', $metadata['updated']);
		Assert::null($metadata['photo']);
	}


	public function testCreateEntity(): void
	{
		$user = User::fromValues([
			'username' => 'jack.black',
			'password' => '12345',
			'type' => UserType::Admin,
			'profile' => ['test' => 'aaa'],
			'metadata' => ['meta' => true],
		]);
		Assert::type(User::class, $user);
		Assert::notNull($user->createdAt);

		$this->orm->users->persistAndFlush($user);
		$this->orm->clear();

		Assert::same(2, $this->orm->users->findAll()->count());
		$user = $this->getUser('jack.black');
		Assert::same('12345', $user->password);
		Assert::same(UserType::Admin, $user->type);
		Assert::same('aaa', $user->profile->test);
		Assert::same(['meta' => true], $user->metadata);
		Assert::notNull($user->createdAt);
		Assert::null($user->updatedAt);
	}


	public function testUpdateEntity(): void
	{
		$user = $this->getUser('john.doe');
		Assert::null($user->updatedAt);

		$user->password = '123456';
		$this->orm->users->persistAndFlush($user);
		$this->orm->clear();

		$user = $this->getUser('john.doe');
		Assert::same('123456', $user->password);
		Assert::notNull($user->updatedAt);
	}


	public function testEntityWithoutTimestamps(): void
	{
		$tag = Tag::fromValues(['name' => 'news']);
		$this->orm->tags->persistAndFlush($tag);

		$tag->name = 'updates';
		$this->orm->tags->persistAndFlush($tag);
		$this->orm->clear();

		$tag = $this->orm->tags->getBy(['name' => 'updates']);
		Assert::type(Tag::class, $tag);
		Assert::same(Tag::class, $tag?->getResourceId());
	}


	public function testFacade(): void
	{
		$facade = new UsersFacade($this->orm);
		Assert::same(UsersRepository::class, $facade->getRepository()::class);

		$users = $facade->getAllUsers();
		Assert::count(1, $users);
		Assert::type(User::class, $users[0]);

		$user = $facade->create(new UserValues('jane.doe', 'secret'));
		$facade->flush();
		Assert::same(UserType::User, $user->type);

		$facade->update($user, new UserValues('jane.doe', 'changed', UserType::Admin));
		$facade->flush();
		$this->orm->clear();

		$user = $this->getUser('jane.doe');
		Assert::same('changed', $user->password);
		Assert::same(UserType::Admin, $user->type);
		Assert::notNull($user->updatedAt);

		$facade->delete($user);
		$facade->flush();
		Assert::count(1, $facade->getAllUsers());
	}


	private function getUser(string $username): User
	{
		$user = $this->orm->users->getBy(['username' => $username]);
		if ($user === null) {
			throw new LogicException("User '$username' not found.");
		}

		return $user;
	}
}


(new EntityTest)->run();
