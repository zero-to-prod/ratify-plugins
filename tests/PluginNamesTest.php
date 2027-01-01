<?php

use Acme\Fixture\Attributes\Table;
use Tests\Project;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\InvalidDefinition;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\ForbiddenDecision\ForbiddenDecision;
use Zerotoprod\RatifyPlugins\ForbiddenDecision\ForbiddenDecisionRule;
use Zerotoprod\RatifyPlugins\KnownKeys\KnownKeys;
use Zerotoprod\RatifyPlugins\Laravel\ForbiddenColumnString\ForbiddenColumnString;
use Zerotoprod\RatifyPlugins\Laravel\LoadedRelation\LoadedRelation;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\Pure\Pure;

/** @param  list<Preset|Exempt>  $define */
function namedDefinition(array $define): Ratify
{
    return new Ratify(
        Project::root().'/tests/Project',
        [new PhpStan(paths: ['app', 'routes'], level: 0), ...$define],
        ['Acme\Fixture' => 'app'],
    );
}

/**
 * @return array<string, array<array-key, mixed>> the arguments of each placed rule, by its identifier
 */
function placedBy(Ratify $Ratify): array
{
    $placed = [];
    $services = $Ratify->tool(PhpStan::class)->config($Ratify)['services'] ?? [];

    foreach (is_array($services) ? $services : [] as $service) {
        if (! is_array($service) || ($service['class'] ?? null) !== PlacedRule::class) {
            continue;
        }

        $arguments = $service['arguments'] ?? [];
        $identifier = is_array($arguments) ? ($arguments['identifier'] ?? null) : null;

        if (is_array($arguments) && is_string($identifier)) {
            $placed[$identifier] = $arguments;
        }
    }

    return $placed;
}

/** @return list<Preset> two of each rule that now takes a name */
function twoOfEach(): array
{
    return [
        new KnownKeys(new In('Acme\Fixture\Actions'), name: 'keysActions'),
        new KnownKeys(new In('Acme\Fixture\Http\Controllers'), name: 'keysControllers'),
        new ForbiddenDecision(in: ['Acme\Fixture\Actions'], name: 'decisionActions'),
        new ForbiddenDecision(in: ['Acme\Fixture\Http\Controllers'], name: 'decisionControllers'),
        new Pure(new In('Acme\Fixture\Values'), name: 'pureValues'),
        new Pure(new In('Acme\Fixture\Rules'), name: 'pureRules'),
        new LoadedRelation(name: 'relationFirst'),
        new LoadedRelation(name: 'relationSecond'),
        new ForbiddenColumnString(paths: ['app/Sources/Pgsql/*.php'], name: 'columnsPgsql', attribute: Table::class),
        new ForbiddenColumnString(paths: ['app/Sources/*/*.php'], name: 'columnsAll', attribute: Table::class),
    ];
}

it('holds two named rules of each kind in one definition', function () {
    $Ratify = namedDefinition(twoOfEach());

    expect($Ratify->problems())->toBeEmpty()
        ->and(array_keys(placedBy($Ratify)))->toContain(
            'keysActions',
            'keysControllers',
            'decisionActions',
            'decisionControllers',
            'pureValues',
            'pureRules',
            'relationFirst',
            'relationSecond',
            'columnsPgsql',
            'columnsAll',
        );
});

it('exempts one of two rules that take a name, or both by the class alone', function () {
    $one = namedDefinition([
        ...twoOfEach(),
        new Exempt('app/Helpers/Money.php', from: ForbiddenDecisionRule::class.':decisionActions', because: 'A test.'),
    ]);
    $both = namedDefinition([
        ...twoOfEach(),
        new Exempt('app/Helpers/Money.php', from: ForbiddenDecisionRule::class, because: 'A test.'),
    ]);
    expect(placedBy($one)['decisionActions']['except'])->toBe([])
        ->and(placedBy($one)['decisionActions']['accounted'])->toBe([['app/Helpers/Money.php', 'exempt.decisionActions.app.Helpers.Money.php']])
        ->and(placedBy($one)['decisionControllers']['accounted'])->toBe([])
        ->and(placedBy($both)['decisionActions']['accounted'])->toBe([['app/Helpers/Money.php', 'exempt.decisionActions.app.Helpers.Money.php']])
        ->and(placedBy($both)['decisionControllers']['accounted'])->toBe([['app/Helpers/Money.php', 'exempt.decisionControllers.app.Helpers.Money.php']]);
});

it('takes the identifier from the class when a rule has no name', function () {
    $Ratify = namedDefinition([
        new KnownKeys(new In('Acme\Fixture\Actions')),
        new ForbiddenDecision(in: ['Acme\Fixture\Actions']),
        new Pure(new In('Acme\Fixture\Values')),
        new LoadedRelation,
        new ForbiddenColumnString(paths: ['app/Sources/Pgsql/*.php'], attribute: Table::class),
    ]);

    expect($Ratify->problems())->toBeEmpty()
        ->and(array_keys(placedBy($Ratify)))->toContain(
            'knownKeys',
            'forbiddenDecision',
            'pure',
            'loadedRelation',
            'forbiddenColumnString',
        );
});

it('refuses a second unnamed rule that differs', function () {
    namedDefinition([
        new ForbiddenDecision(in: ['Acme\Fixture\Actions'], instead: 'A.'),
        new ForbiddenDecision(in: ['Acme\Fixture\Actions'], instead: 'B.'),
    ]);
})->throws(InvalidDefinition::class, 'They differ, and must agree.');
