<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Attributes\FromRequest;
use Acme\Fixture\Http\Attributes\SignedInUser;
use Acme\Fixture\Http\Requests\MoveObjectRequest;
use Acme\Fixture\Storage\DB\Pgsql\Models\UserModel;

final readonly class CarefulController
{
    /** Several, which one attribute cannot fill. */
    public function variadic(MoveObjectRequest ...$MoveObjectRequest): void {}

    /** Called from here, by position. */
    private function helper(MoveObjectRequest $MoveObjectRequest, #[SignedInUser] UserModel $UserModel): void {}

    /** Sorted, the default would be ignored. */
    public function optional(#[FromRequest] MoveObjectRequest $MoveObjectRequest, #[SignedInUser] ?UserModel $UserModel = null): void {}
}

?>
