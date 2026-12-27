<?php

use Pest\Arch\Support\UserDefinedFunctions;
use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\Exemption;
use Zerotoprod\Ratify\Expectations\HasSuffix;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Expectations\IsKind;
use Zerotoprod\Ratify\Expectations\MayUse;
use Zerotoprod\Ratify\Expectations\ParametersOrdered;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Not;
use Zerotoprod\RatifyPlugins\DataModels\DataModels;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenFunctions;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\SensitiveData\SensitiveData;

/** @return array<string, string> two classes, one of which implements Countable */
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

it('passes and fails a rule that no shape can write', function (string $declaration, bool $isFinal) {
    expect(PlantedProject::results(countingProject($declaration), [new PestArch, countables()]))->toMatchArray([
        'countables' => $isFinal,
        'it has no problems in the definition' => true,
    ]);
})->with(['kept' => ['final', true], 'broken' => ['', false]]);

it('fails for a rule that selects nothing, unless it may', function (bool $optional) {
    expect(PlantedProject::results(countingProject('final'), [new PestArch, countables($optional, 'ArrayAccess')]))
        ->toMatchArray(['it has no problems in the definition' => $optional]);
})->with(['required' => false, 'optional' => true]);

it('leaves out what a rule is exempt from', function () {
    $results = PlantedProject::results(countingProject(''), [new PestArch, countables(), new Exemption('countables', 'Acme\Planted\One\CountsThing', 'A test.')]);

    expect($results)->not->toHaveKey('countables')->and($results['it has no problems in the definition'])->toBeTrue();
});

it('asks all that a rule expects in its one test', function () {
    $Rule = new Rule('countables', new Implementing('Countable'), [new IsFinal, new HasSuffix('Other')], 'So.');

    expect(PlantedProject::results(countingProject('final'), [new PestArch, $Rule])['countables'])->toBeFalse();
});

it('has no test for what only another tool checks', function () {
    $Ordered = new ParametersOrdered(['First']);
    $results = PlantedProject::results(countingProject('final'), [
        new PestArch, new Rector(['src']), new ForbiddenFunctions('functions', ['exit']),
        new Rule('ordered', new Implementing('Countable'), [$Ordered], 'So.'),
        new Rule('both', new Implementing('Countable'), [new IsFinal, $Ordered], 'So.'),
    ]);

    expect($results)->not->toHaveKey('ordered')
        ->and($results)->toMatchArray(['both' => true, 'functions' => true]);
});

it('keeps the list of functions from when it was first asked', function () {
    // tests/Pest.php asked for it, before this file declared any.
    PestArch::listFunctions();

    expect(UserDefinedFunctions::get())->not->toContain('countingproject');
});

it('asks each folder that a name stands for what is bound for it', function (string $uses, bool $passes) {
    $file = fn (string $folder, string $type): string => "<?php\n\nnamespace Acme\Planted\\$folder;\n\nclass One { public ?\Acme\Planted\\$type \$one; }\n";
    $Rule = new Rule('systems', new In('Acme\Planted\Systems\<S>'), [new MayUse(['Acme\Planted\Sources\<S>'])], 'So.');

    $results = PlantedProject::results([
        'src/Systems/Mail/One.php' => $file('Systems\Mail', 'Sources\Mail\Thing'),
        // What the other system may use, and it may not.
        'src/Systems/Chat/One.php' => $file('Systems\Chat', $uses),
        'src/Sources/Mail/Thing.php' => "<?php\n\nnamespace Acme\Planted\Sources\Mail;\n\nclass Thing {}\n",
        'src/Sources/Chat/Thing.php' => "<?php\n\nnamespace Acme\Planted\Sources\Chat;\n\nclass Thing {}\n",
    ], [new PestArch, $Rule]);

    expect($results['systems'])->toBe($passes);
})->with(['its own' => ['Sources\Chat\Thing', true], 'that of another' => ['Sources\Mail\Thing', false]]);

it('fails for a file without a class that something is asked of', function () {
    $results = PlantedProject::results(
        ['src/Kept/One.php' => "<?php\n\nnamespace Acme\Planted\Kept;\n\nclass One {}\n", 'src/Kept/functions.php' => "<?php\n\nnamespace Acme\Planted\Kept;\n\nfunction one(): void {}\n"],
        [new PestArch, new Rule('unused', new Not(new In('Acme\Planted\Other')), new IsKind(Kind::Class_), 'So.')],
    );

    expect($results['unused'])->toBeFalse()->and($results['it loads every class'])->toBeTrue();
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
    );
    $passes = ! $isBroken;

    expect($results)->toMatchArray(['dataModels.kind' => true, 'dataModels' => $passes, 'sensitiveData' => $passes]);
})->with(['kept' => false, 'broken' => true]);
