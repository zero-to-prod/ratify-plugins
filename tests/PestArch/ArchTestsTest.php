<?php

use Pest\ArchPresets\Security;
use Symfony\Component\Process\Process;
use Tests\PestArch\OtherArchTest;
use Tests\PestArch\PlantedProject;
use Tests\Project;
use Zerotoprod\Ratify\Difference;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\InvalidDefinition;
use Zerotoprod\Ratify\Problem;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenFunctions;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PestArch\TextFiles;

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

/** @return array<string, string> a view that has the text, beside one that has not */
function projectWithText(): array
{
    return ['src/One.php' => '<?php namespace Acme\Planted; class One {}', 'views/broken.blade.php' => '{{ planted() }}', 'views/clean.blade.php' => '{{ clean }}'];
}

/** @return array<string, string> as projectWithText() is, but with no view that has the text */
function projectWithoutText(): array
{
    return ['src/One.php' => '<?php namespace Acme\Planted; class One {}', 'views/clean.blade.php' => '{{ clean }}'];
}

it('checks each except and each exemption of a text rule, and accepts one with a match under it', function (array $files, bool $passes, ForbiddenText|Exempt ...$define) {
    expect(archResults(PlantedProject::results($files, [new PestArch, ...array_values($define)])))->toBe(['text' => $passes]);
})->with([
    'an except of the file that has the text' => [projectWithText(), true, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views'], except: ['views/broken.blade.php'])],
    'an except of a file with no text' => [projectWithoutText(), false, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views'], except: ['views/clean.blade.php'])],
    'an except of a path that is not there' => [projectWithoutText(), false, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views'], except: ['views/gone.blade.php'])],
    'an owner of the file that has the text' => [projectWithText(), true, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views'], owners: ['views/broken.blade.php'])],
    'an owner of a file with no text, which is not reported' => [projectWithoutText(), true, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views'], owners: ['views/clean.blade.php'])],
    'a strict exemption of a file with no text' => [projectWithoutText(), false, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views']), new Exempt('views/clean.blade.php', from: 'text', because: 'A file.')],
    'an exemption of a file with no text, that may change nothing' => [projectWithoutText(), true, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views']), new Exempt('views/clean.blade.php', from: 'text', because: 'A file.', mayChangeNothing: true)],
    'an exemption of the file that has the text' => [projectWithText(), true, new ForbiddenText('/planted\(/', 'Do not.', 'text', ['views']), new Exempt('views/broken.blade.php', from: 'text', because: 'A file.')],
]);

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

it('reports an except path and an in folder that are not there, as ratify does', function () {
    $root = sys_get_temp_dir().'/places-'.bin2hex(random_bytes(6));
    mkdir("$root/src", recursive: true);
    mkdir("$root/views", recursive: true);
    file_put_contents("$root/src/One.php", '<?php namespace Acme\Planted; class One {}');
    file_put_contents("$root/views/a.blade.php", '{{ a }}');
    $problems = fn (ForbiddenText $ForbiddenText): array => array_map(
        fn (Problem $Problem): string => "{$Problem->kind->value}: $Problem->message",
        new Ratify($root, [new PestArch, $ForbiddenText], ['Acme\Planted' => 'src'])->problems(),
    );

    try {
        expect($problems(new ForbiddenText('/a/', 'Do not.', 'text', ['views'], except: ['views/gone.blade.php'])))
            ->toBe(['missingFolder: There is no views/gone.blade.php, which text is about.'])
            ->and($problems(new ForbiddenText('/a/', 'Do not.', 'text', ['gone'])))
            ->toBe(['missingFolder: There is no gone, which text is about. It is in none of `namespaces`. Write its path, such as `tests/Unit`.']);
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }
});

/** @return array<string, mixed> a definition as the ledger prints it */
function printedDefinition(Ratify $Ratify): array
{
    /** @var array<string, mixed> */
    return json_decode((string) json_encode($Ratify, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
}

/** @return array<string, mixed> the text rule as the ledger prints it, which is the value of its contribution */
function printedRule(ForbiddenText $ForbiddenText): array
{
    /** @var array{contributions: array<string, array<string, array<string, array{value: array<string, mixed>}>>>} $printed */
    $printed = printedDefinition(new Ratify(Project::root().'/tests/Project', [new PestArch, $ForbiddenText], ['Acme\Fixture' => 'app']));

    return $printed['contributions'][ForbiddenText::class][$ForbiddenText->key()]['value'];
}

it('prints a text rule as it did, until it has an except', function () {
    expect(printedRule(new ForbiddenText('/x/', 'Do not.', 'text', ['views'])))->toBe(['matching' => '/x/', 'instead' => 'Do not.', 'name' => 'text', 'in' => ['views'], 'files' => '*.php'])
        ->and(printedRule(new ForbiddenText('/x/', 'Do not.', 'text', ['views'], except: ['views/a.blade.php'])))->toBe(['matching' => '/x/', 'instead' => 'Do not.', 'name' => 'text', 'in' => ['views'], 'files' => '*.php', 'except' => ['exclusion' => ['views/a.blade.php']]])
        ->and(printedRule(new ForbiddenText('/x/', 'Do not.', 'text', ['views'], owners: ['views/a.blade.php'])))->toBe(['matching' => '/x/', 'instead' => 'Do not.', 'name' => 'text', 'in' => ['views'], 'files' => '*.php', 'owners' => ['views/a.blade.php']]);
});

it('reports no change in the ledger for a text rule that is not changed, and shows an except that is added', function () {
    $definition = fn (string ...$except): array => printedDefinition(new Ratify(Project::root().'/tests/Project', [new PestArch, new ForbiddenText('/one/', 'Do not.', 'text', ['resources/views'], except: array_values($except))], ['Acme\Fixture' => 'app']));

    expect(new Difference($definition(), $definition())->changes)->toBeEmpty()
        ->and(new Difference($definition(), $definition('resources/views/a.blade.php'))->changes)->not->toBeEmpty();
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

it('fails for a function that the project uses, and takes its exemption', function () {
    // Names that this package does not use, as Pest looks in it too.
    $files = [
        'src/Calls.php' => '<?php namespace Acme\Planted; class Calls { public function sound(): string { return soundex("a"); } }',
        'src/Runs.php' => '<?php namespace Acme\Planted; class Runs { public function run(): mixed { return eval("1;"); } }',
        'src/Named.php' => '<?php namespace Acme\Planted; class Named { public function metaphone(): string { return $this->metaphone(); } }',
    ];
    $define = [
        new PestArch,
        new ForbiddenFunctions(['soundex'], 'Do not.', 'called'),
        new ForbiddenFunctions(['eval'], 'Do not.', 'construct'),
        new ForbiddenFunctions(['metaphone'], 'Do not.', 'method'),
    ];
    $exempt = [
        new Exempt('Acme\Planted\Calls', from: 'called', because: 'A file.'),
        new Exempt('src', from: 'construct', because: 'A folder.'),
    ];

    expect(archResults(PlantedProject::results($files, $define)))->toEqual(['called' => false, 'construct' => false, 'method' => true])
        ->and(archResults(PlantedProject::results($files, [...$define, ...$exempt])))->toHaveCount(3)->each->toBeTrue();
});

it('fails for an exemption that the project uses no function in, and takes one that may change nothing', function () {
    $files = [
        'src/Calls.php' => '<?php namespace Acme\Planted; class Calls { public function sound(): string { return soundex("a"); } }',
        'src/Quiet.php' => '<?php namespace Acme\Planted; class Quiet { public function quiet(): int { return 1; } }',
    ];
    $define = [new PestArch, new ForbiddenFunctions(['soundex'], 'Do not.', 'called'), new Exempt('Acme\Planted\Calls', from: 'called', because: 'A file.')];

    expect(archResults(PlantedProject::results($files, [...$define, new Exempt('Acme\Planted\Quiet', from: 'called', because: 'A file.')])))->toBe(['called' => false])
        ->and(archResults(PlantedProject::results($files, [...$define, new Exempt('Acme\Planted\Quiet', from: 'called', because: 'A file.', mayChangeNothing: true)])))->toBe(['called' => true]);
});

it('has the functions of the preset that it takes the place of', function () {
    preg_match_all("/^\s+'(\w+)',$/m", (string) file_get_contents((string) new ReflectionClass(Security::class)->getFileName()), $matches);

    expect(ForbiddenFunctions::security)->toEqualCanonicalizing($matches[1]);
});

it('refuses to be about no function', function () {
    new ForbiddenFunctions([], 'Do not.', 'none');
})->throws(InvalidArgumentException::class, 'none has no function.');

it('lists and reads the files of one definition once', function () {
    $root = sys_get_temp_dir().'/texts-'.bin2hex(random_bytes(6));
    mkdir($root);
    file_put_contents("$root/one.txt", 'before');
    file_put_contents("$root/large.txt", str_repeat('a', 16_777_216));
    $Ratify = archTestDefinition();
    $TextFiles = TextFiles::of($Ratify);
    $read = fn (TextFiles $From, string $name): string => $From->contents($From->in($root, $name)[0]);

    expect($read($TextFiles, 'one.txt'))->toBe('before')
        ->and(strlen($read($TextFiles, 'large.txt')))->toBe(16_777_216);

    file_put_contents("$root/one.txt", 'after');
    file_put_contents("$root/large.txt", 'small');
    file_put_contents("$root/two.txt", '');

    expect(TextFiles::of($Ratify))->toBe($TextFiles)
        ->and($read($TextFiles, 'one.txt'))->toBe('before')
        ->and($read($TextFiles, 'large.txt'))->toBe('small')
        ->and($read(TextFiles::of(archTestDefinition()), 'one.txt'))->toBe('after');

    array_map(unlink(...), glob("$root/*") ?: []);
    rmdir($root);
});
