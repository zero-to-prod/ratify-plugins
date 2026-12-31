<?php

use Pest\Arch\Support\UserDefinedFunctions;
use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\Checks;
use Zerotoprod\Ratify\ClassesIn;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations\BeFinal;
use Zerotoprod\Ratify\Expectations\BeOfKind;
use Zerotoprod\Ratify\Expectations\BeReadonly;
use Zerotoprod\Ratify\Expectations\ExtendNothing;
use Zerotoprod\Ratify\Expectations\HaveSuffix;
use Zerotoprod\Ratify\Expectations\NotUse;
use Zerotoprod\Ratify\Expectations\OrderParametersBy;
use Zerotoprod\Ratify\Expectations\UseOnly;
use Zerotoprod\Ratify\Expectations\UseTraits;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Requirement;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Not;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\Ratify\Subject;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PestArch\RuleTests;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Rector\Rector;

/** @return array<string, string> two classes, one of which implements Countable */
function countingProject(string $declaration): array
{
    return [
        'src/One/CountsThing.php' => "<?php\n\nnamespace Acme\Planted\One;\n\n$declaration class CountsThing implements \Countable { public function count(): int { return 0; } }\n",
        'src/Two/Other.php' => "<?php\n\nnamespace Acme\Planted\Two;\n\nclass Other {}\n",
    ];
}

/** What no shape can say: it is of the classes that implement an interface, wherever they are. */
function countables(bool $optional = false, string $interface = 'Countable'): EveryClass
{
    return new EveryClass(new Implementing($interface), must: [new BeFinal, new HaveSuffix('Thing')], because: 'So.', name: 'countables', mayMatchNothing: $optional);
}

function askedRequirement(Expectation $Expectation, string $class = 'Acme\Planted\One\Subject'): Requirement
{
    return new Requirement(
        Subject: new Subject(path: 'src/'.str_replace('\\', '/', $class).'.php', class: $class),
        Expectation: $Expectation,
        rule: 'rule',
        because: 'So.',
        mayAutoFix: false,
    );
}

it('groups separate equal expectations under one key', function () {
    $First = new BeFinal;
    $Second = new BeFinal;
    $asked = RuleTests::asked(new Checks([
        askedRequirement($First, 'Acme\Planted\One\First'),
        askedRequirement($Second, 'Acme\Planted\One\Second'),
    ], []));

    expect(array_keys($asked['rule']))->toHaveCount(1)
        ->and(array_keys($asked['rule'][json_encode($First, JSON_THROW_ON_ERROR)][1]))
        ->toBe(['Acme\Planted\One\First', 'Acme\Planted\One\Second']);
});

it('keeps bound expectations with different captures apart', function () {
    $Thing = (new HaveSuffix('<Name>'))->bind(['Name' => 'Thing']);
    $Other = (new HaveSuffix('<Name>'))->bind(['Name' => 'Other']);
    $asked = RuleTests::asked(new Checks([
        askedRequirement($Thing, 'Acme\Planted\One\Thing'),
        askedRequirement($Other, 'Acme\Planted\One\Other'),
    ], []));

    expect(array_keys($asked['rule']))->toHaveCount(2)
        ->and($asked['rule'][json_encode($Thing, JSON_THROW_ON_ERROR)][1])->toHaveKey('Acme\Planted\One\Thing')
        ->and($asked['rule'][json_encode($Other, JSON_THROW_ON_ERROR)][1])->toHaveKey('Acme\Planted\One\Other');
});

it('keeps encoding unusual expectation data', function () {
    $Expectation = new HaveSuffix('Ünïcode/"Thing"');
    $asked = RuleTests::asked(new Checks([askedRequirement($Expectation)], []));

    expect(array_keys($asked['rule']))->toBe([json_encode($Expectation, JSON_THROW_ON_ERROR)]);
});

it('throws when an expectation cannot be encoded', function () {
    $Expectation = new class implements Expectation
    {
        public static function name(): string
        {
            return 'custom';
        }

        public static function slot(): string
        {
            return 'custom';
        }

        public static function appliesTo(): ?array
        {
            return null;
        }

        public function describe(): string
        {
            return 'be custom';
        }

        public function contradicts(Expectation $Other): bool
        {
            return false;
        }

        /** @return list<string> */
        public function mentions(): array
        {
            return [];
        }

        /** @param array<string, string> $captures */
        public function bind(array $captures): static
        {
            return $this;
        }

        public function jsonSerialize(): string
        {
            return "\xB1\x31";
        }
    };

    expect(fn () => RuleTests::asked(new Checks([askedRequirement($Expectation)], [])))
        ->toThrow(JsonException::class);
});

it('passes and fails a rule that no shape can write', function (string $declaration, bool $isFinal) {
    expect(PlantedProject::results(countingProject($declaration), [new PestArch, countables()]))->toMatchArray([
        'countables' => $isFinal,
        'it has no problems in the definition' => true,
    ]);
})->with(['kept' => ['final', true], 'broken' => ['', false]]);

it('registers a passing test for a rule that selects nothing, unless it may', function (bool $optional) {
    expect(PlantedProject::results(countingProject('final'), [new PestArch, countables($optional, 'ArrayAccess')]))
        ->toMatchArray(['countables' => true, 'it has no problems in the definition' => $optional]);
})->with(['required' => false, 'optional' => true]);

it('passes when all its classes are exempt', function () {
    $results = PlantedProject::results(countingProject(''), [new PestArch, countables(), new Exempt('Acme\Planted\One\CountsThing', from: 'countables', because: 'A test.')]);

    expect($results)->toMatchArray(['countables' => true, 'it has no problems in the definition' => true]);
});

it('asks all that a rule expects in its one test', function () {
    $Rule = new EveryClass(new Implementing('Countable'), must: [new BeFinal, new HaveSuffix('Other')], because: 'So.', name: 'countables');

    expect(PlantedProject::results(countingProject('final'), [new PestArch, $Rule])['countables'])->toBeFalse();
});

it('has no test for what only another tool checks', function () {
    $Ordered = new OrderParametersBy(['First']);
    $results = PlantedProject::results(countingProject('final'), [
        new PestArch, new Rector(['src']), new ForbiddenText('/exit/', 'Do not.', 'functions', ['src']),
        new EveryClass(new Implementing('Countable'), must: [$Ordered], because: 'So.', name: 'ordered'),
        new EveryClass(new Implementing('Countable'), must: [new BeFinal, $Ordered], because: 'So.', name: 'both'),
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
    $Rule = new EveryClass(new In('Acme\Planted\Systems\<S>'), must: [new UseOnly(['Acme\Planted\Sources\<S>'])], because: 'So.', name: 'systems');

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
        [new PestArch, new EveryClass(new Not(new In('Acme\Planted\Other')), must: new BeOfKind(Kind::Class_), because: 'So.', name: 'unused')],
    );

    expect($results['unused'])->toBeFalse();
});

it('does not read unrelated files when only one rule is selected', function () {
    $results = PlantedProject::results(
        [
            'src/One/Subject.php' => "<?php\n\nnamespace Acme\\Planted\\One;\n\nfinal class Subject {}\n",
            'src/Two/Broken.php' => '<?php class {',
        ],
        [new PestArch, new ClassesIn('Acme\Planted\One', must: new BeFinal)],
        'beFinal',
    );

    expect($results)->toBe(['Acme\Planted\One.beFinal' => true]);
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
            new PestArch, new PhpStan(['src'], 9),
            // The recipes for data models and for secrets.
            new EveryClass(new In('Acme\Planted\Models'), must: [new BeOfKind(Kind::Class_)], because: 'So.', name: 'dataModels.kind', mayMatchNothing: true),
            new EveryClass(new AllOf(new In('Acme\Planted\Models'), new OfKind(Kind::Class_)), must: [new BeFinal, new BeReadonly, new ExtendNothing, new UseTraits([$trait])], because: 'So.', name: 'dataModels', mayMatchNothing: true),
            new EveryClass(new In('Acme\Planted\Pages'), must: [new NotUse([$secret])], because: 'So.', name: 'secretsNotSent', mayMatchNothing: true),
        ],
    );
    $passes = ! $isBroken;

    expect($results)->toMatchArray(['dataModels.kind' => true, 'dataModels' => $passes, 'secretsNotSent' => $passes]);
})->with(['kept' => false, 'broken' => true]);
