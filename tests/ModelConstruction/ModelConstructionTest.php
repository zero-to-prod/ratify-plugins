<?php

use Tests\PhpStan\AllRules;
use Tests\PhpStan\FixtureRuleTestCase;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstruction;
use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstructionRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

/** One for each layer of the fixtures, so that they need no other plugin. */
function modelConstructionRules(): AllRules
{
    return new AllRules(array_map(fn (ModelConstructionRule $ModelConstructionRule): PlacedRule => new PlacedRule(new Places, $ModelConstructionRule), [
        new ModelConstructionRule(new Places, 'Acme\Fixture\Http\Requests', ['from', 'of'], 'never', 'Take it as a parameter.'),
        new ModelConstructionRule(new Places, 'Acme\Fixture\Http\Headers', ['from'], 'requestHeaders', 'Build it from the headers.', 'className'),
        new ModelConstructionRule(new Places, 'Acme\Fixture\Http\Responses', ['from'], 'arrayLiteral', 'Build it from an array.', 'className'),
    ]));
}

it('reports the marked lines and nothing else', function (string $fixture) {
    $this->assertReportsMarkedLines(modelConstructionRules(), __DIR__."/Fixtures/$fixture");
})->with(['ModelConstructionRule-requests.php', 'ModelConstructionRule-headers.php', 'ModelConstructionRule-responses.php']);

it('leaves the class that may build one alone', function () {
    $this->assertReportsMarkedLines(new PlacedRule(
        new Places,
        new ModelConstructionRule(new Places, 'Acme\Fixture\Http\Requests', ['from'], 'never', 'No.'),
        except: ['Fixtures\ModelConstructionAllowed\Builder'],
    ), __DIR__.'/Fixtures/ModelConstructionRule-allowed.php');
});

it('rewrites what has one rewrite', function (string $fixture) {
    $this->useRule(modelConstructionRules());
    $this->fix(__DIR__."/Fixtures/$fixture", __DIR__."/Fixtures/$fixture.fixed");
})->with(['ModelConstructionRule-headers-fix.php', 'ModelConstructionRule-responses-fix.php']);

it('names a variable in camelCase, and never gives one name to two', function () {
    $this->useRule(new AllRules(array_map(
        fn (string $layer): PlacedRule => new PlacedRule(new Places, new ModelConstructionRule(new Places, $layer, ['from'], 'any', 'Name it for its class.', 'camelCase')),
        ['Acme\Inside', 'Acme\Outside'],
    )));
    $this->fix(__DIR__.'/Fixtures/ModelConstructionRule-camelCase-fix.php', __DIR__.'/Fixtures/ModelConstructionRule-camelCase-fix.php.fixed');
});

it('refuses what it does not know', function (string $argument, string $variable, string $message) {
    expect(fn () => new ModelConstruction('one', layer: 'Acme\One', builders: ['from'], argument: $argument, message: 'No.', variable: $variable))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'an argument' => ['nevr', 'any', 'one has nevr as its argument, which is none of never, requestHeaders, arrayLiteral, any.'],
    'a variable' => ['never', 'classname', 'one has classname as its variable, which is none of any, className, camelCase.'],
]);

/** @return array<string, mixed> what PHPStan is told of a rule for the layer, in the project of the fixtures */
function configFor(BackedEnum|string $layer): array
{
    $Architecture = new Architecture(FixtureRuleTestCase::root(), Layer::class, 'Acme\Fixture', 'app', plugins: [
        new PhpStan(level: 0, paths: ['app']),
        new ModelConstruction('one', layer: $layer, builders: ['from'], argument: 'never', message: 'No.'),
    ]);

    return $Architecture->plugin(PhpStan::class)->config($Architecture);
}

it('refuses a layer that is not there', function (string $layer, string $message) {
    expect(fn () => configFor($layer))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'a namespace' => ['Acme\Fixture\Http\Request', 'ModelConstructionRule:one is about Acme\Fixture\Http\Request, which is neither'],
    'a namespace of another project' => ['Acme\Fixtures\Http\Requests', 'is about Acme\Fixtures\Http\Requests, which is neither'],
    'a path, as a class is not in one' => ['app/Http/Requests', 'is about app/Http/Requests, which is neither'],
    'what comes before any number of folders' => ['Acme\Fixture\Missing\**\Requests', 'is about Acme\Fixture\Missing\**\Requests, which is neither'],
    'the name of a layer' => ['request', 'ask for layers that are neither a case nor a role: request.'],
]);

it('takes a layer that is there', function (BackedEnum|string $layer) {
    expect(configFor($layer))->toHaveKey('services');
})->with([
    'a case' => [Layer::requests],
    'the name of a layer' => ['requests'],
    'a namespace' => ['\Acme\Fixture\Http\Requests'],
    'a class' => ['Acme\Fixture\Http\Requests\OrderRequest'],
    'a namespace with a name in it' => ['Acme\Fixture\Integrations\<System>\DataModels'],
    'one below any number of folders' => ['Acme\Fixture\**\DataModels'],
]);
