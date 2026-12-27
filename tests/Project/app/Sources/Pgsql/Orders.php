<?php

namespace Acme\Fixture\Sources\Pgsql;

use Acme\Fixture\Attributes\Table;

#[Table('orders')]
enum Orders: string
{
    case id = 'id';
    case note = 'note';
    case revision = 'revision';
}
