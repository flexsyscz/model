<?php declare(strict_types=1);

namespace Tests\Resources;

use Nextras\Orm\Model\Model;
use Tests\Resources\Tags\TagsRepository;
use Tests\Resources\Users\UsersRepository;


/**
 * @property-read TagsRepository $tags
 * @property-read UsersRepository $users
 */
final class Orm extends Model
{
}
