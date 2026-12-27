<?php

use Pest\Arch\Support\UserDefinedFunctions;
use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\Exemption;
use Zerotoprod\Ratify\Expectations\HasSuffix;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Expectations\MayUse;
use Zerotoprod\Ratify\Expectations\ParametersOrdered;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\DataModels\DataModels;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenFunctions;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\SensitiveData\SensitiveData;

/** @return array<string, string> two classes that implement Countable, in folders that nothing else says anything of */
function countingProject(string $declaration): array
{
    return [
        'src/One/CountsThing.php' => "<?php\n\nnamespace Acme\Planted\One;\n\n$declaration class CountsThing implements \Countable { public function count(): int { return 0; } }\n",
        'src/Two/Other.php' => "<?php\n\nnamespace Acme\Planted\Two;\n\nclass Other {}\n",
    ];
}

/** What no shape can say: it is of the classes that implement an interface, wherever they are. */
function countables(bool $optional = false, string $interface = 'Countable'): Rule
{
    return new Rule('countables', new Implementing($interface), [new IsFinal, new HasSuffix('Thing')], 'So.', optional: $optional);
}

/**
 * @param  list<Rule>  $rules
 * @param  list<Exemption>  $exemptions
 * @return array<string, bool> those of the rules that were given
 */
function ruleResults(array $rules, string $declaration = 'final', array $exemptions = []): array
{
    $results = PlantedProject::results(countingProject($declaration), [new PestArch], $exemptions, ['Acme\Planted' => []], $rules);

    return array_filter($results, fn (string $name): bool => $name === 'countables' || str_contains($name, 'selects nothing'), ARRAY_FILTER_USE_KEY);
}

it('passes and fails a rule that no shape can write', function (string $declaration, bool $isFinal) {
    expect(ruleResults([countables()], $declaration))->toEqual([
        'countables' => $isFinal,
        'it has no rule that selects nothing' => true,
    ]);
})->with(['kept' => ['final', true], 'broken' => ['', false]]);

it('fails for a rule that selects nothing, unless it may', function (bool $optional) {
    expect(ruleResults([countables($optional, 'ArrayAccess')]))->toEqual([
        'countables' => true,
        'it has no rule that selects nothing' => $optional,
    ]);
})->with(['required' => false, 'optional' => true]);

it('leaves out what a rule is exempt from', function () {
    $results = ruleResults([countables()], '', [new Exemption(['rule:countables:IsFinal'], ['Acme\Planted\One\CountsThing'], 'A test.')]);

    expect($results['countables'])->toBeTrue();
});

it('asks all that a rule expects in its one test', function () {
    $Rule = new Rule('countables', new Implementing('Countable'), [new IsFinal, new HasSuffix('Other')], 'So.');

    expect(ruleResults([$Rule])['countables'])->toBeFalse();
});

it('has no test for what only another tool checks', function () {
    $Ordered = new ParametersOrdered(['First']);
    $results = PlantedProject::results(countingProject('final'), [new PestArch, new Rector(['src']), new ForbiddenFunctions('functions', ['exit'])], shapes: ['Acme\Planted' => []], rules: [
        new Rule('ordered', new Implementing('Countable'), [$Ordered], 'So.'),
        new Rule('both', new Implementing('Countable'), [new IsFinal, $Ordered], 'So.'),
    ]);

    expect($results)->not->toHaveKey('ordered')
        ->and($results)->toMatchArray(['both' => true, 'functions' => true]);
});

it('does not look for a class in a file that is said to have none', function (array $shape, bool $passes) {
    $files = ['src/Kept/One.php' => "<?php\n\nnamespace Acme\Planted\Kept;\n\nclass One {}\n", 'src/Kept/functions.php' => "<?php\n\nnamespace Acme\Planted\Kept;\n\nfunction one(): void {}\n"];

    expect(PlantedProject::results($files, [new PestArch], shapes: ['Acme\Planted\Kept' => $shape])['it loads every class'])->toBe($passes);
})->with(['said' => [['withoutClass' => ['functions.php']], true], 'not said' => [[], false]]);

it('keeps the list of functions from when it was first asked', function () {
    // tests/Pest.php asked for it, before this file declared any.
    PestArch::listFunctions();

    expect(UserDefinedFunctions::get())->not->toContain('countingproject');
});

it('asks each folder that a name stands for what is bound for it', function () {
    $file = fn (string $folder, string $uses): string => "<?php\n\nnamespace Acme\Planted\\$folder;\n\nclass One { public ?\Acme\Planted\\$uses \$one; }\n";
    $Rule = new Rule('systems', new In('Acme\Planted\Systems\<S>'), [new MayUse(['Acme\Planted\Sources\<S>'])], 'So.');

    $results = PlantedProject::results([
        'src/Systems/Mail/One.php' => $file('Systems\Mail', 'Sources\Mail\Thing'),
        // What the other system may use, and it may not.
        'src/Systems/Chat/One.php' => $file('Systems\Chat', 'Sources\Mail\Thing'),
        'src/Sources/Mail/Thing.php' => "<?php\n\nnamespace Acme\Planted\Sources\Mail;\n\nclass Thing {}\n",
    ], [new PestArch], shapes: ['Acme\Planted' => []], rules: [$Rule]);

    expect($results['systems [S=Mail]'])->toBeTrue()
        ->and($results['systems [S=Chat]'])->toBeFalse();
});

/* Ratify gives a shape two rules where folders that are as deep differ on `fix`, and both are of one test. */
it('keeps what a class is asked where only one of two folders is to be fixed', function () {
    $results = PlantedProject::results(
        ['src/Systems/One/Subject.php' => "<?php\n\nnamespace Acme\Planted\Systems\One;\n\nclass Subject {}\n"],
        [new PestArch],
        shapes: [
            'Acme\Planted\Systems\<System>' => ['classes' => ['Subject' => ['final' => true]]],
            'Acme\Planted\Systems\One' => ['fix' => false],
        ],
    );

    expect($results['Acme\Planted\Systems\<System>.classes.Subject.final.unfixed'])->toBeFalse();
});

it('fails for what breaks a rule that a plugin brings', function (bool $isBroken) {
    // Both are planted, and so are not there to be seen.
    /** @var class-string $secret */
    $secret = 'Acme\Planted\Secrets\Secret';
    /** @var class-string $trait */
    $trait = 'Acme\Planted\Traits\Model';
    $file = fn (string $folder, string $declaration): string => "<?php\n\nnamespace Acme\Planted\\$folder;\n\n$declaration\n";
    $results = PlantedProject::results(
        [
            'src/Secrets/Secret.php' => $file('Secrets', 'class Secret {}'),
            'src/Traits/Model.php' => $file('Traits', 'trait Model {}'),
            'src/Models/One.php' => $file('Models', $isBroken ? 'class One {}' : 'final readonly class One { use \Acme\Planted\Traits\Model; }'),
            'src/Pages/Page.php' => $file('Pages', 'class Page { '.($isBroken ? "public ?\\$secret \$secret; " : '').'}'),
        ],
        [
            new PestArch, new PhpStan(9, ['src']),
            new DataModels($trait, in: ['Acme\Planted\Models']),
            new SensitiveData(names: '/token$/', message: 'Take a value.', secrets: [$secret], sent: ['Acme\Planted\Pages']),
        ],
        shapes: ['Acme\Planted' => []],
    );
    $passes = ! $isBroken;

    expect($results)->toMatchArray(['dataModels.kind' => true, 'dataModels' => $passes, 'sensitiveData' => $passes]);
})->with(['kept' => false, 'broken' => true]);
