<?php

namespace Acme\Fixture\Models;

use Acme\Fixture\Database\Factories\UserFactory;
use Acme\Fixture\Values\EmailAddressValue;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id
 * @property string $name
 * @property EmailAddressValue $email
 * @property string|null $password
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected static string $factory = UserFactory::class;
}
