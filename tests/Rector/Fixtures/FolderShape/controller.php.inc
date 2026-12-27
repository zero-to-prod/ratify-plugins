<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Attributes\IfMatchRevision;
use Acme\Fixture\Http\Attributes\SignedInUser;
use Acme\Fixture\Http\Requests\DestroyObjectRequest;
use Acme\Fixture\Http\Requests\MoveObjectRequest;
use Acme\Fixture\Storage\DB\Pgsql\Models\UserModel;
use Acme\Fixture\Values\RevisionValue;

class ShapelessController
{
    public function __invoke(
        DestroyObjectRequest $DestroyObjectRequest,
        \stdClass $between,
        #[IfMatchRevision] RevisionValue $RevisionValue,
        #[SignedInUser] UserModel $UserModel,
        string $bucket,
    ): void {}

    public function nullable(?MoveObjectRequest $MoveObjectRequest): void {}

    public function union(DestroyObjectRequest|MoveObjectRequest $Request): void {}
}

?>
-----
<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Attributes\FromRequest;
use Acme\Fixture\Http\Attributes\IfMatchRevision;
use Acme\Fixture\Http\Attributes\SignedInUser;
use Acme\Fixture\Http\Requests\DestroyObjectRequest;
use Acme\Fixture\Http\Requests\MoveObjectRequest;
use Acme\Fixture\Storage\DB\Pgsql\Models\UserModel;
use Acme\Fixture\Values\RevisionValue;

final readonly class ShapelessController
{
    public function __invoke(
        #[SignedInUser] UserModel $UserModel,
        \stdClass $between,
        #[IfMatchRevision] RevisionValue $RevisionValue,
        #[FromRequest]
        DestroyObjectRequest $DestroyObjectRequest,
        string $bucket,
    ): void {}

    public function nullable(#[FromRequest]
    ?MoveObjectRequest $MoveObjectRequest): void {}

    public function union(#[FromRequest]
    DestroyObjectRequest|MoveObjectRequest $Request): void {}
}

?>
