<?php

use Acme\Fixture\Routes\Api;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\Laravel\Routes\Routes;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertRecipeReports('routes', __DIR__.'/Fixtures/RouteRegistrationRule.php');
});

it('takes a method, a closure and other calls when told to', function () {
    FixtureRuleTestCase::define([new Routes(enums: [Api::class => null], controllers: ['Acme\Fixture\Http\Controllers'], closures: true, methods: true, calls: ['middleware'])]);
    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/RouteRegistrationRule-any.php');
});

it('rewrites an action', function () {
    $this->useRecipes('routes');
    $this->fix(__DIR__.'/Fixtures/RouteRegistrationRule-fix.php', __DIR__.'/Fixtures/RouteRegistrationRule-fix.php.fixed');
});

it('refuses to be without enums', function () {
    new Routes(enums: [], controllers: []);
})->throws(InvalidArgumentException::class, 'There are no enums');

it('checks no pattern of a request without a method that takes one', function () {
    $names = fn (Routes $Routes): string => (string) json_encode(broughtBy([new PhpStan(9, ['app']), $Routes])->all(PhpStanRule::class));

    expect($names(new Routes([Api::class => null], [])))->toContain('Match the request with a pattern')
        ->and($names(new Routes([Api::class => null], [], patterns: [])))->not->toContain('Match the request with a pattern');
});
