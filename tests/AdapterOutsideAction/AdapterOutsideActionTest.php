<?php

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use PHPStan\Analyser\Error;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\AdapterOutsideAction\AdapterOutsideAction;
use Zerotoprod\RatifyPlugins\AdapterOutsideAction\AdapterOutsideActionRule;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

it('reports adapter use outside actions and nothing else', function () {
    $this->assertReportsMarkedLines(AdapterOutsideActionRule::class, __DIR__.'/Fixtures/AdapterOutsideActionRule.php');
});

it('judges a class of the root namespace, and one without a name by where it is written', function () {
    $this->assertReportsMarkedLines(AdapterOutsideActionRule::class, __DIR__.'/Fixtures/AdapterOutsideActionRule-edges.php');
});

it('reports nothing that has no layer to go to', function (array $layers, array $messages) {
    $Places = new Places([...['actions' => [], 'integrations' => [], 'calls' => []], ...$layers]);
    $Boundaries = new Boundaries(FixtureRuleTestCase::createReflectionProvider(), $Places, [
        'http' => [PendingRequest::class, Http::class],
        'persistence' => [Model::class, Builder::class],
    ]);
    $this->useRule(new PlacedRule($Places, new AdapterOutsideActionRule($Boundaries, $Places, ['actions'], ['integrations'], [], [], [], ['event'], []), in: ['app']));
    $errors = $this->gatherAnalyserErrors([__DIR__.'/Fixtures/AdapterOutsideActionRule.php']);

    expect(array_values(array_unique(array_map(fn (Error $Error): string => $Error->getMessage(), $errors))))->toBe($messages);
})->with([
    'no app layer' => [['app' => [], 'actions' => ['Acme\\Fixture\\Actions']], []],
    'only the app layer' => [['app' => ['Acme\\Fixture']], []],
    'actions' => [['app' => ['Acme\\Fixture'], 'actions' => ['Acme\\Fixture\\Actions']], [
        'Illuminate\\Support\\HigherOrderCollectionProxy::save() is used outside Acme\\Fixture\\Actions.',
        'event() is used outside Acme\\Fixture\\Actions.',
    ]],
    'integrations' => [['app' => ['Acme\\Fixture'], 'integrations' => ['Acme\\Fixture\\Integrations']], [
        'Illuminate\\Support\\Facades\\Http::withToken() is used outside Acme\\Fixture\\Integrations.',
        'Illuminate\\Support\\Facades\\Http::get() is used outside Acme\\Fixture\\Integrations.',
    ]],
]);

it('adds the methods that only configure to those a class has', function () {
    $PhpStanRule = new AdapterOutsideAction(alsoConfiguring: [Redis::class => ['client'], Http::class => ['fake']])->plugins()[0];
    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->options['configuring'])->toBe([Redis::class => ['enableEvents', 'client'], Http::class => ['fake']]);
});
