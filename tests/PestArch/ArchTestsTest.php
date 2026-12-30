<?php

use Tests\PestArch\OtherArchTest;
use Tests\PestArch\PlantedProject;
use Tests\Project;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\InvalidDefinition;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

/** @return array<string, string> a class that breaks each rule, and a view that does */
function brokenProject(): array
{
    return [
        'src/Broken.php' => '<?php namespace Acme\Planted; class Broken { public function end(): never { exit; } }',
        'views/broken.blade.php' => '{{ planted() }}',
        'views/whole.blade.php' => '{{ $planted }}',
    ];
}

/** @return list<ForbiddenText> each rule as it is broken, and as it is not */
function plantedArchTests(): array
{
    return [
        new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views']),
        new ForbiddenText('/absent\(/', 'Do not.', 'otherText', ['views']),
    ];
}

/**
 * @param  array<string, bool>  $results
 * @return array<string, bool> without the tests of the definition itself */
function archResults(array $results): array
{
    return array_diff_key($results, ['it has no problems in the definition' => true]);
}

it('fails for what is planted, and for nothing else', function () {
    expect(archResults(PlantedProject::results(brokenProject(), [new PestArch, ...plantedArchTests()])))->toEqual([
        'text' => false, 'otherText' => true,
    ]);
});

it('gives each its exemption', function () {
    $results = PlantedProject::results(brokenProject(), [
        new PestArch, ...plantedArchTests(),
        new Exempt('views/broken.blade.php', from: 'text', because: 'A file.'),
    ]);

    expect(archResults($results))->toHaveCount(2)->each->toBeTrue();
});

it('fails when there is no file to look for the text in', function () {
    $results = PlantedProject::results(['src/One.php' => '<?php namespace Acme\Planted; class One {}', 'views/one.txt' => ''], [new PestArch, new ForbiddenText('/one/', 'Do not.', 'text', ['views'])]);

    expect(archResults($results))->toBe(['text' => false]);
});

it('takes files of another kind, in each of its folders', function () {
    $results = PlantedProject::results(
        ['src/One.php' => '<?php namespace Acme\Planted; class One {}', 'views/one.twig' => 'clean', 'assets/two.js' => 'alert(1)'],
        [new PestArch, new ForbiddenText('/alert/', 'Do not.', 'markup', ['views'], '*.twig'), new ForbiddenText('/alert/', 'Do not.', 'both', ['views', 'assets'], '*.*')],
    );

    expect($results)->toMatchArray(['markup' => true, 'both' => false]);
});

it('refuses to be about no folder', function () {
    new ForbiddenText('/a/', 'Do not.', 'text', []);
})->throws(InvalidArgumentException::class, 'text has no folder.');

it('refuses a pattern that is not one', function () {
    expect(fn () => new ForbiddenText('/(/', 'Do not.', 'text', ['views']))->toThrow(InvalidArgumentException::class, 'text has /(/ as its matching, which is not a regular expression.');
});

/** @param  list<Exempt>  $exemptions */
function archTestDefinition(array $exemptions = [], string $text = 'text'): Ratify
{
    return new Ratify(Project::root().'/tests/Project', [
        new PestArch, new OtherArchTest('functions'), new ForbiddenText('/one/', 'Do not.', $text, ['resources/views']), ...$exemptions,
    ], ['Acme\Fixture' => 'app']);
}

it('knows an arch test by its name, and refuses a misspelled one', function () {
    $Ratify = archTestDefinition([new Exempt('app', from: ['functions', 'text', PestArch::phpPreset], because: 'A test.')]);

    expect($Ratify->disabledRulesFor($Ratify->tool(PestArch::class)))->toHaveCount(3)
        ->and(fn () => archTestDefinition([new Exempt('app', from: 'function', because: 'A test.')]))
        ->toThrow(InvalidDefinition::class, 'An Exempt is from function, which is not an EveryClass, and is a rule of none of the tools: pest.');
});

it('refuses two of different kinds with one name', function () {
    expect(fn () => archTestDefinition(text: 'functions')->jsonSerialize())->toThrow(InvalidArgumentException::class, 'Two arch tests are named functions.')
        ->and(fn () => archTestDefinition(text: PestArch::phpPreset)->jsonSerialize())->toThrow(InvalidArgumentException::class);
});

it('refuses duplicate names whenever its tests are asked for', function () {
    $Ratify = archTestDefinition(text: 'functions');
    $PestArch = $Ratify->tool(PestArch::class);

    expect(fn () => PestArch::tests($Ratify))->toThrow(InvalidArgumentException::class, 'Two arch tests are named functions.')
        ->and(fn () => PestArch::tests($Ratify))->toThrow(InvalidArgumentException::class, 'Two arch tests are named functions.')
        ->and(fn () => $PestArch->owns('functions', $Ratify))->toThrow(InvalidArgumentException::class, 'Two arch tests are named functions.');
});

it('keeps its tests for each definition, and not one for another', function () {
    $first = archTestDefinition([], 'text');
    $second = archTestDefinition([], 'other');
    $PestArch = $first->tool(PestArch::class);
    $tests = PestArch::tests($first);
    $firstKeys = array_keys($tests);
    $secondKeys = array_keys(PestArch::tests($second));
    sort($firstKeys);
    sort($secondKeys);

    expect(PestArch::tests($first))->toBe($tests)
        ->and($PestArch->settings($first))->toBe(['tests' => array_keys($tests)])
        ->and($firstKeys)->toBe(['functions', 'text'])
        ->and($PestArch->owns('text', $first))->toBeTrue()
        ->and($PestArch->owns('missing', $first))->toBeFalse()
        ->and($secondKeys)->toBe(['functions', 'other'])
        ->and($PestArch->owns('text', $second))->toBeFalse()
        ->and($PestArch->owns('other', $second))->toBeTrue();
});

it('says what a test of a project\'s own is to ignore where it is off', function () {
    $Ratify = archTestDefinition([new Exempt(['app/Models', 'app/Helpers/Money.php'], from: 'functions', because: 'A test.')]);
    $PestArch = $Ratify->tool(PestArch::class);

    expect($PestArch->ignored($Ratify, 'functions'))->toBe(['Acme\Fixture\Models\\', 'Acme\Fixture\Helpers\Money'])
        ->and($PestArch->ignored($Ratify, 'text'))->toBeEmpty()
        ->and($PestArch->offPaths($Ratify, 'functions'))->toBe([
            Project::root().'/tests/Project/app/Models',
            Project::root().'/tests/Project/app/Helpers/Money.php',
        ])
        ->and($PestArch->offPaths($Ratify, 'text'))->toBeEmpty();
});

it('keeps disabled rules for each definition apart', function () {
    $first = archTestDefinition([new Exempt('app/Models', from: 'text', because: 'A test.')]);
    $second = archTestDefinition([new Exempt('app/Http/Controllers', from: 'text', because: 'A test.')]);

    expect($first->tool(PestArch::class)->ignored($first, 'text'))->toBe(['Acme\Fixture\Models\\'])
        ->and($second->tool(PestArch::class)->ignored($second, 'text'))->toBe(['Acme\Fixture\Http\Controllers\\']);
});
