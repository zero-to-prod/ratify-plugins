<?php

namespace Acme\Fixture\Storage\DB\Pgsql\Models;

use Acme\Fixture\Traits\DataModel;

final readonly class UserModel
{
    use DataModel;

    public int $id;
}
