<?php

use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

it('uses one finder for every search', function () {
    expect(Syntax::finder())->toBe(Syntax::finder())
        ->and(Syntax::find([new FuncCall(new Name('trim'))], FuncCall::class))->toHaveCount(1)
        ->and(Syntax::find([new FuncCall(new Name('trim'))], FuncCall::class))->toHaveCount(1);
});
