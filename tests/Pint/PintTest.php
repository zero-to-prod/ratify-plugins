<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Tests\Project;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\InvalidDefinition;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\Pint\Pint;
use Zerotoprod\RatifyPlugins\Pint\PintRule;

/**
 * @param  list<Contribution>  $contributions
 * @param  list<string>  $planted
 */
function pintDefinition(array $contributions, array $planted = []): Ratify
{
    return new Ratify(FixtureRuleTestCase::root(), $contributions, ['Acme\Fixture' => 'app'], $planted);
}

/** @return array<string, string> the files that Pint is to have, by their paths */
function pintFiles(Ratify $Ratify): array
{
    return $Ratify->tool(Pint::class)->files($Ratify);
}

it('writes the preset, the rules and what is left out', function () {
    $files = pintFiles(pintDefinition([
        new Pint('laravel', skipping: ['docs']),
        new PintRule('strict_comparison'),
        new PintRule('array_syntax', ['syntax' => 'long']),
        new PintRule('concat_space', false),
    ], planted: ['app/Sources/*']));

    expect($files)->toHaveKeys(['pint.json'])
        ->and(json_decode($files['pint.json'], true))->toEqual([
            'preset' => 'laravel',
            // Pint takes a `*` as itself.
            'exclude' => ['docs', 'app/Sources/Mail', 'app/Sources/Pgsql'],
            'rules' => ['strict_comparison' => true, 'array_syntax' => ['syntax' => 'long'], 'concat_space' => false],
        ]);
});

it('writes no rules as an object, as Pint takes them by name', function () {
    expect(pintFiles(pintDefinition([new Pint('psr12')]))['pint.json'])->toContain('"rules": {}');
});

it('has settings that show what a change does', function () {
    $Ratify = pintDefinition([new Pint('laravel', skipping: ['docs']), new PintRule('strict_comparison')]);

    expect(json_decode((string) json_encode($Ratify), true))
        ->toHaveKey('tools.pint', ['preset' => 'laravel', 'skipping' => ['exclusion' => ['docs']]])
        ->toHaveKey('contributions.'.PintRule::class.'.strict_comparison.value', ['name' => 'strict_comparison', 'value' => true]);
});

it('has pint.json as the definition of this package says', function () {
    expect(pintFiles(Ratify::load(Project::root().'/ratify.php'))['pint.json'])->toBe(file_get_contents(Project::root().'/pint.json'));
});

it('refuses two settings of one rule', function () {
    pintDefinition([new Pint('laravel'), new PintRule('concat_space'), new PintRule('concat_space', false)]);
})->throws(InvalidDefinition::class, 'concat_space');
