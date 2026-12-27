<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Tests\Project;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\Pint\Pint;
use Zerotoprod\RatifyPlugins\Pint\PintRule;

/**
 * @param  list<Plugin>  $plugins
 * @param  list<string>  $planted
 */
function pintArchitecture(array $plugins, array $planted = []): Architecture
{
    return new Architecture(FixtureRuleTestCase::root(), Layer::class, 'Acme\Fixture', 'app', planted: $planted, plugins: $plugins);
}

/** @return array<string, string> the files that Pint is to have, by their paths */
function pintFiles(Architecture $Architecture): array
{
    return $Architecture->plugin(Pint::class)->files($Architecture);
}

it('writes the preset, the rules and what is left out', function () {
    $files = pintFiles(pintArchitecture([
        new Pint('laravel', exclude: ['docs']),
        new PintRule('strict_comparison'),
        new PintRule('array_syntax', ['syntax' => 'long']),
        new PintRule('concat_space', false),
    ], planted: ['app/Sources/*']));

    expect($files)->toHaveKeys(['pint.json'])
        ->and(json_decode($files['pint.json'], true))->toBe([
            'preset' => 'laravel',
            // Pint takes a `*` as itself.
            'exclude' => ['docs', 'app/Sources/Mail', 'app/Sources/Pgsql'],
            'rules' => ['strict_comparison' => true, 'array_syntax' => ['syntax' => 'long'], 'concat_space' => false],
        ]);
});

it('writes no rules as an object, as Pint takes them by name', function () {
    expect(pintFiles(pintArchitecture([new Pint('psr12')]))['pint.json'])->toContain('"rules": {}');
});

it('has settings that show what a change does', function () {
    $Architecture = pintArchitecture([new Pint('laravel', exclude: ['docs']), new PintRule('strict_comparison')]);
    $Pint = $Architecture->plugin(Pint::class);

    expect($Pint->settings($Architecture))->toBe(['preset' => 'laravel', 'exclude' => ['docs'], 'rules' => ['strict_comparison' => true]])
        ->and($Pint->exclusions())->toBe(['exclude']);
});

it('has pint.json as the definition of this package says', function () {
    expect(pintFiles(Architecture::load(Project::root().'/architecture.php'))['pint.json'])->toBe(file_get_contents(Project::root().'/pint.json'));
});

it('refuses two settings of one rule', function () {
    pintArchitecture([new Pint('laravel'), new PintRule('concat_space'), new PintRule('concat_space', false)])->jsonSerialize();
})->throws(InvalidArgumentException::class, 'concat_space');
