<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\Responses\ResponseBodyRule;
use Zerotoprod\RatifyPlugins\Responses\Responses;

pest()->extend(FixtureRuleTestCase::class);

it('reports a body without a model', function () {
    $this->assertReportsMarkedLines(ResponseBodyRule::class, __DIR__.'/Fixtures/ResponseBodyRule.php');
});

it('reports a route file', function () {
    $Places = new Places(root: __DIR__);
    $Check = new ResponseBodyRule(new Boundaries(FixtureRuleTestCase::createReflectionProvider()), checks: ['arrayReturn', 'untypedBody', 'looseHeaders']);

    $this->assertReportsMarkedLines(new PlacedRule($Places, $Check, in: ['Fixtures/routes']), __DIR__.'/Fixtures/routes/ResponseBodyRule.php');
});

it('leaves other files without a namespace alone', function () {
    $this->assertReportsMarkedLines(ResponseBodyRule::class, __DIR__.'/Fixtures/ResponseBodyRule-elsewhere.php');
});

it('refuses what would report less', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'nowhere to look' => [fn () => new Responses(in: [], models: ['responses'], props: ['props'])->plugins(), 'ResponseBodyRule is about nowhere.'],
    'nowhere for props' => [fn () => new Responses(in: ['controllers'], models: ['responses'], props: []), 'There is nowhere for the props'],
    'no checks' => [fn () => new Responses(in: ['controllers'], models: ['responses'], props: ['props'], checks: []), 'There are no checks.'],
    'a misspelled check' => [
        fn () => new Responses(in: ['controllers'], models: ['responses'], props: ['props'], checks: ['untypedBody', 'arrayRetrun']),
        'arrayRetrun is among the checks, which are arrayReturn, untypedBody, looseHeaders.',
    ],
]);
