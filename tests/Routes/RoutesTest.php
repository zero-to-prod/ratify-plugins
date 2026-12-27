<?php

use Acme\Fixture\Routes\Api;
use Acme\Fixture\Routes\Web;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\Routes\RouteRegistrationRule;
use Zerotoprod\RatifyPlugins\Routes\Routes;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $rule, string $fixture) {
    $this->assertReportsMarkedLines($rule, __DIR__."/Fixtures/$fixture");
})->with([
    'a route registered loosely' => [RouteRegistrationRule::class, 'RouteRegistrationRule.php'],
]);

it('takes any action, and other calls, when told to', function () {
    $this->assertReportsMarkedLines(new RouteRegistrationRule(
        new Places(['controllers' => ['Acme\Fixture\Http\Controllers']]),
        enums: [Api::class => null],
        action: 'any',
        allowedCalls: ['middleware'],
    ), __DIR__.'/Fixtures/RouteRegistrationRule-any.php');
});

it('rewrites what has one rewrite', function (string $rule, string $fixture) {
    $this->useRule($rule);
    $this->fix(__DIR__."/Fixtures/$fixture", __DIR__."/Fixtures/$fixture.fixed");
})->with([
    'an action' => [RouteRegistrationRule::class, 'RouteRegistrationRule-fix.php'],
]);

it('refuses what would report less', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no enums' => [fn () => new Routes(enums: []), 'There are no enums'],
    'an action' => [fn () => new Routes(enums: [Web::class => 'uri'], action: 'invokeable'), 'The action is invokeable, which is none of invokable, any.'],
]);
