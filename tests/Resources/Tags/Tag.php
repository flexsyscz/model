<?php declare(strict_types=1);

namespace Tests\Resources\Tags;

use Flexsyscz\Model\Entity;


/**
 * Entity without createdAt and updatedAt.
 *
 * @property        int                             $id                         {primary}
 * @property        string                          $name
 */
final class Tag extends Entity
{
}
