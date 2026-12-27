<?php

use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

it('knows what is called when it is written out', function (Expr $Expr, ?string $name) {
    expect(Syntax::called($Expr))->toBe($name);
})->with([
    'a function' => [new Expr\FuncCall(new Name('trim')), 'trim'],
    'a function in a variable' => [new Expr\FuncCall(new Expr\Variable('one')), null],
    'a method' => [new Expr\MethodCall(new Expr\Variable('one'), new Identifier('save')), 'save'],
    'a method that may not be there' => [new Expr\NullsafeMethodCall(new Expr\Variable('one'), new Identifier('save')), 'save'],
    'a static method' => [new Expr\StaticCall(new Name('One'), new Identifier('of')), 'of'],
    'a method in a variable' => [new Expr\MethodCall(new Expr\Variable('one'), new Expr\Variable('name')), null],
    'nothing' => [new Expr\Variable('one'), null],
]);
