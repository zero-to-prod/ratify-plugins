<?php

namespace Acme\Fixture\Sources\Pgsql;

use Acme\Fixture\Attributes\Table;

#[Table('users')]
enum Users: string
{
    case id = 'id';
    case name = 'name';
    case email = 'email';
    case password = 'password';
}
