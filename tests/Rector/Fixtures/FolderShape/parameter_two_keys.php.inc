<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Requests\DestroyObjectRequest;
use Acme\Fixture\Http\Requests\MoveObjectRequest;

class InjectedController
{
    public function destroy(DestroyObjectRequest $DestroyObjectRequest): void {}

    public function move(MoveObjectRequest $MoveObjectRequest): void {}
}

?>
-----
<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Attributes\FromRequest;
use Acme\Fixture\Http\Attributes\SignedInUser;
use Acme\Fixture\Http\Attributes\IfMatchRevision;
use Acme\Fixture\Http\Requests\DestroyObjectRequest;
use Acme\Fixture\Http\Requests\MoveObjectRequest;

class InjectedController
{
    public function destroy(#[FromRequest]
    #[SignedInUser]
    #[IfMatchRevision]
    DestroyObjectRequest $DestroyObjectRequest): void {}

    public function move(#[FromRequest]
    #[IfMatchRevision]
    MoveObjectRequest $MoveObjectRequest): void {}
}

?>
