<?php declare(strict_types=1);

namespace Tests\Resources\Users;


enum UserType: string
{
	case Guest = 'guest';
	case User = 'user';
	case Manager = 'manager';
	case Admin = 'admin';
}
