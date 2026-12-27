<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ArithmeticOnName\ArithmeticOnName;
use Zerotoprod\RatifyPlugins\ArithmeticOnName\ArithmeticOnNameRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports arithmetic on a revision', function () {
    $this->assertReportsMarkedLines(ArithmeticOnNameRule::class, __DIR__.'/Fixtures/ArithmeticOnNameRule.php');
});

it('refuses a name that is not a regular expression', function () {
    new ArithmeticOnNameRule('revision', []);
})->throws(InvalidArgumentException::class, 'names is not a regular expression');

it('refuses what it does not know', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'an operator' => [fn () => new ArithmeticOnName('stock', names: '/^stock$/', use: [], operators: ['+', 'x']), 'stock has x among its operators, which are + - * / % **.'],
    'no operator' => [fn () => new ArithmeticOnName('stock', names: '/^stock$/', use: [], operators: []), 'stock has no operators.'],
    'an operand' => [fn () => new ArithmeticOnName('stock', names: '/^stock$/', use: [], operand: 'litteral'), 'stock has litteral as its operand, which is none of literal, any.'],
]);
