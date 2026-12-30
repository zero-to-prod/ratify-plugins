<?php

use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

it('knows a facade by its name and its alias', function () {
    expect(Syntax::isFacade('Illuminate\Support\Facades\DB', 'Illuminate\Support\Facades\DB'))->toBeTrue()
        ->and(Syntax::isFacade('DB', 'Illuminate\Support\Facades\DB'))->toBeTrue()
        ->and(Syntax::isFacade('Other', 'Illuminate\Support\Facades\DB'))->toBeFalse();
});

it('uses one finder for every search', function () {
    expect(Syntax::finder())->toBe(Syntax::finder())
        ->and(Syntax::find([new FuncCall(new Name('trim'))], FuncCall::class))->toHaveCount(1)
        ->and(Syntax::find([new FuncCall(new Name('trim'))], FuncCall::class))->toHaveCount(1);
});
