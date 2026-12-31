<?php

use PHPUnit\Framework\ExpectationFailedException;
use Tests\PestArch\PlantedProject;
use Tests\Project;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations\BeFinal;
use Zerotoprod\Ratify\Expectations\BeInvokable;
use Zerotoprod\Ratify\Expectations\BeOfKind;
use Zerotoprod\Ratify\Expectations\BeReadonly;
use Zerotoprod\Ratify\Expectations\BeUsedOnlyBy;
use Zerotoprod\Ratify\Expectations\Extend;
use Zerotoprod\Ratify\Expectations\ExtendNothing;
use Zerotoprod\Ratify\Expectations\HaveAttributes;
use Zerotoprod\Ratify\Expectations\HaveFolderPrefix;
use Zerotoprod\Ratify\Expectations\HaveMethods;
use Zerotoprod\Ratify\Expectations\HaveNoConstructor;
use Zerotoprod\Ratify\Expectations\HaveNoPublicMethodsBesides;
use Zerotoprod\Ratify\Expectations\HaveParameterAttributes;
use Zerotoprod\Ratify\Expectations\HavePrefix;
use Zerotoprod\Ratify\Expectations\HaveReturnType;
use Zerotoprod\Ratify\Expectations\HaveSuffix;
use Zerotoprod\Ratify\Expectations\Implement;
use Zerotoprod\Ratify\Expectations\NotBeOfKind;
use Zerotoprod\Ratify\Expectations\NotExtend;
use Zerotoprod\Ratify\Expectations\NotHaveAttributes;
use Zerotoprod\Ratify\Expectations\NotHaveSuffix;
use Zerotoprod\Ratify\Expectations\NotImplement;
use Zerotoprod\Ratify\Expectations\NotUse;
use Zerotoprod\Ratify\Expectations\OrderParametersBy;
use Zerotoprod\Ratify\Expectations\UseOnly;
use Zerotoprod\Ratify\Expectations\UseTraits;
use Zerotoprod\Ratify\IncompleteSubject;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Subject;
use Zerotoprod\RatifyPlugins\PestArch\Expectations;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

/**
 * A subject with every shape list filled in, so a check depends only on what it is given.
 *
 * @param  array{kind?: Kind|null, backing?: string|null, parents?: list<string>, interfaces?: list<string>, traits?: list<string>, attributes?: list<string>, unresolved?: list<string>, final?: bool, readonly?: bool, methods?: list<string>, publicMethods?: list<string>, returnTypes?: array<string, string>}  $overrides
 */
function directSubject(string $class, array $overrides = []): Subject
{
    return new Subject(
        path: 'src/'.str_replace('\\', '/', $class).'.php',
        class: $class,
        kind: $overrides['kind'] ?? Kind::Class_,
        line: 1,
        backing: $overrides['backing'] ?? null,
        parents: $overrides['parents'] ?? [],
        interfaces: $overrides['interfaces'] ?? [],
        traits: $overrides['traits'] ?? [],
        attributes: $overrides['attributes'] ?? [],
        unresolved: $overrides['unresolved'] ?? [],
        final: $overrides['final'] ?? false,
        readonly: $overrides['readonly'] ?? false,
        methods: $overrides['methods'] ?? [],
        publicMethods: $overrides['publicMethods'] ?? [],
        returnTypes: $overrides['returnTypes'] ?? [],
    );
}

/** @return string|null why the check failed, or null when it passed */
function directFailure(Expectation $Expectation, Subject $Subject): ?string
{
    $Expectations = new Expectations(new Ratify(Project::root().'/tests/Project', [], ['Acme\Fixture' => 'app']));

    try {
        $Expectations->check($Expectation, [$Subject]);
    } catch (Throwable $Failure) {
        return $Failure->getMessage();
    }

    return null;
}

/**
 * @param  array<string, string>  $files
 * @param  list<Expectation>  $expectations
 * @return array<string, bool> whether each expectation passes for the classes in `Acme\Planted\One`
 */
function plantedOne(array $files, array $expectations): array
{
    $rules = array_map(
        fn (Expectation $Expectation): EveryClass => new EveryClass(
            new In('Acme\Planted\One'),
            must: $Expectation,
            because: 'So.',
            name: $Expectation::name(),
        ),
        $expectations,
    );
    $results = PlantedProject::results($files, [new PestArch, ...$rules]);

    return array_combine(
        array_map(fn (Expectation $Expectation): string => $Expectation::name(), $expectations),
        array_map(fn (Expectation $Expectation): bool => $results[$Expectation::name()], $expectations),
    );
}

/** @return array<string, string> */
function oneFile(string $declaration): array
{
    return ['src/One/Subject.php' => "<?php\n\nnamespace Acme\Planted\One;\n\n$declaration\n"];
}

it('translates every expectation, direct or through Pest', function () {
    $Expectations = [
        new BeOfKind(Kind::Class_), new BeFinal, new BeReadonly, new Extend('Acme\Base'), new ExtendNothing,
        new Implement('Acme\Contract'), new UseTraits('Acme\Helps'), new HaveAttributes('Acme\Mark'),
        new NotHaveAttributes('Acme\Mark'), new HavePrefix('Thing'), new HaveFolderPrefix('Nest', 'Acme\Planted'),
        new HaveSuffix('Thing'), new NotHaveSuffix('Old'), new BeInvokable, new HaveNoConstructor,
        new HaveMethods('handle'), new HaveNoPublicMethodsBesides(['__invoke']), new HaveReturnType('string', on: 'handle'),
        new NotBeOfKind(Kind::Enum), new NotExtend('Acme\Base'), new NotImplement('Acme\Contract'),
        new UseOnly('Acme\Planted\Other'), new NotUse('Acme\Planted\Other'), new BeUsedOnlyBy('Acme\Planted\Users'),
    ];
    $PestArch = new PestArch;
    $Ratify = new Ratify(Project::root().'/tests/Project', [], ['Acme\Fixture' => 'app']);

    expect($Expectations)->toHaveCount(24)
        ->and(array_map(fn (Expectation $Expectation): bool => $PestArch->canCheck($Expectation, $Ratify), $Expectations))
        ->toBe(array_fill(0, 24, true));
});

it('refuses an expectation it does not translate', function () {
    $Expectations = new Expectations(new Ratify(Project::root().'/tests/Project', [], ['Acme\Fixture' => 'app']));

    expect(fn () => $Expectations->check(new OrderParametersBy(['First']), []))
        ->toThrow(InvalidArgumentException::class, 'Pest does not check');
});

it('translates none of the expectations of another tool', function () {
    $Expectations = [
        new OrderParametersBy(['First']),
        new HaveParameterAttributes(['Acme\Planted' => 'Acme\Mark']),
    ];

    foreach ($Expectations as $Expectation) {
        expect(Expectations::translates($Expectation))->toBeFalse()
            ->and(Expectations::translates($Expectation))->toBeFalse();
    }
});

it('checks repeatedly for one definition without keeping state between attempts', function () {
    $Ratify = new Ratify(Project::root().'/tests/Project', [], ['Acme\Fixture' => 'app']);
    $Expectation = new BeFinal;
    $passing = directSubject('Acme\Planted\Passing', ['final' => true]);
    $failing = directSubject('Acme\Planted\Failing');
    $first = new Expectations($Ratify);
    $second = new Expectations($Ratify);

    expect(Expectations::translates($Expectation))->toBeTrue()
        ->and(Expectations::translates($Expectation))->toBeTrue();

    $first->check($Expectation, [$passing]);
    $first->check($Expectation, [$passing]);
    $second->check($Expectation, [$passing]);

    expect(fn () => $second->check($Expectation, [$failing]))->toThrow(ExpectationFailedException::class);
});

it('reuses cached subject views between checks and expectations instances', function () {
    $Ratify = new Ratify(Project::root().'/tests/Project', [], ['Acme\Fixture' => 'app']);
    $Subject = directSubject('Acme\Planted\One\Subject', [
        'parents' => ['Acme\Planted\Base'],
        'interfaces' => ['Acme\Planted\Contract'],
        'traits' => ['Acme\Planted\Helps'],
        'attributes' => ['Acme\Planted\Mark'],
        'methods' => ['handle'],
        'publicMethods' => ['handle'],
        'returnTypes' => ['handle' => 'string'],
    ]);
    $checks = [
        new Extend('Acme\Planted\Base'),
        new Implement('Acme\Planted\Contract'),
        new UseTraits('Acme\Planted\Helps'),
        new HaveAttributes('Acme\Planted\Mark'),
        new HaveMethods('HANDLE'),
        new HaveNoPublicMethodsBesides(['HANDLE']),
        new HaveReturnType('string', on: 'handle'),
        new NotExtend('Acme\Planted\Other'),
        new NotImplement('Acme\Planted\Other'),
    ];
    $first = new Expectations($Ratify);
    $second = new Expectations($Ratify);

    foreach ($checks as $Expectation) {
        $first->check($Expectation, [$Subject]);
        $first->check($Expectation, [$Subject]);
        $second->check($Expectation, [$Subject]);
    }

    expect(fn () => $second->check(new HaveMethods('missing'), [$Subject]))
        ->toThrow(ExpectationFailedException::class)
        ->and(fn () => $second->check(new HaveReturnType('string', on: 'missing'), [$Subject]))
        ->toThrow(ExpectationFailedException::class);
});

it('reads only the fields that a check asks of a partial subject', function () {
    $Ratify = new Ratify(Project::root().'/tests/Project', [], ['Acme\Fixture' => 'app']);
    $Subject = new Subject(
        path: 'src/Acme/Planted/Partial.php',
        class: 'Acme\Planted\Partial',
        kind: Kind::Class_,
        parents: ['Acme\Planted\Base'],
    );
    $Expectations = new Expectations($Ratify);

    $Expectations->check(new Extend('Acme\Planted\Base'), [$Subject]);

    expect(fn () => $Expectations->check(new HaveMethods('handle'), [$Subject]))
        ->toThrow(IncompleteSubject::class)
        ->and(fn () => $Expectations->check(new HaveAttributes('Acme\Mark'), [$Subject]))->toThrow(IncompleteSubject::class);

    $Expectations->check(new Extend('Acme\Planted\Base'), [$Subject]);
});

it('does not let a class extend itself, and lets it extend an ancestor', function () {
    $Subject = directSubject('Acme\Planted\Child', ['parents' => ['Acme\Planted\Base']]);

    expect(directFailure(new Extend('Acme\Planted\Child'), $Subject))->not->toBeNull()
        ->and(directFailure(new Extend('Acme\Planted\Base'), $Subject))->toBeNull();
});

it('checks the prefix of the short name and the suffix of the full name', function () {
    $Subject = directSubject('Acme\Planted\ThingSubject');

    expect(directFailure(new HavePrefix('Thing'), $Subject))->toBeNull()
        ->and(directFailure(new HavePrefix('thing'), $Subject))->not->toBeNull()
        ->and(directFailure(new HavePrefix('Acme'), $Subject))->not->toBeNull()
        ->and(directFailure(new HaveSuffix('Subject'), $Subject))->toBeNull()
        ->and(directFailure(new HaveSuffix('Planted\ThingSubject'), $Subject))->toBeNull()
        ->and(directFailure(new HaveSuffix('Thing'), $Subject))->not->toBeNull()
        ->and(directFailure(new NotHaveSuffix('Subject'), $Subject))->toContain('ends with Subject');
});

it('checks a prefix of a name without a namespace', function () {
    expect(directFailure(new HavePrefix('Thing'), directSubject('ThingSubject')))->toBeNull();
});

it('checks methods and public methods without case', function () {
    $Subject = directSubject('Acme\Planted\One\Subject', [
        'methods' => ['Handle', '__construct'],
        'publicMethods' => ['Handle', '__construct'],
    ]);

    expect(directFailure(new HaveMethods(['HANDLE']), $Subject))->toBeNull()
        ->and(directFailure(new BeInvokable, $Subject))->toContain('is not invokable')
        ->and(directFailure(new HaveNoConstructor, $Subject))->toContain('has a constructor')
        ->and(directFailure(new HaveNoPublicMethodsBesides(['HANDLE', '__CONSTRUCT']), $Subject))->toBeNull()
        ->and(directFailure(new HaveNoPublicMethodsBesides(['handle']), $Subject))->toContain('public method __construct');

    $Protected = directSubject('Acme\Planted\One\Subject', ['methods' => ['handle'], 'publicMethods' => []]);

    expect(directFailure(new HaveNoPublicMethodsBesides([]), $Protected))->toBeNull()
        ->and(directFailure(new HaveMethods(['missing']), $Protected))->toContain('does not have method missing');
});

it('checks attributes without case or a leading slash, and only on the declaration', function () {
    $Subject = directSubject('Acme\Planted\One\Subject', ['attributes' => ['Acme\Planted\Support\Mark']]);

    expect(directFailure(new HaveAttributes('\acme\planted\support\mark'), $Subject))->toBeNull()
        ->and(directFailure(new NotHaveAttributes('ACME\PLANTED\SUPPORT\MARK'), $Subject))->toContain('has attribute')
        ->and(directFailure(new HaveAttributes('Acme\Planted\Support\Missing'), $Subject))->toContain('missing attribute');
});

it('matches interfaces and traits without case or a leading slash', function () {
    $Subject = directSubject('Acme\Planted\One\Subject', [
        'interfaces' => ['Acme\Planted\Support\Contract'],
        'traits' => ['Acme\Planted\Support\Helps'],
    ]);

    expect(directFailure(new Implement('\acme\planted\support\contract'), $Subject))->toBeNull()
        ->and(directFailure(new Implement('ACME\PLANTED\SUPPORT\MISSING'), $Subject))->toContain('does not implement')
        ->and(directFailure(new NotImplement('ACME\PLANTED\SUPPORT\CONTRACT'), $Subject))->toContain('implements ACME\PLANTED\SUPPORT\CONTRACT')
        ->and(directFailure(new UseTraits('\acme\planted\support\helps'), $Subject))->toBeNull()
        ->and(directFailure(new NotImplement('\acme\planted\support\contract'), $Subject))->toContain('implements');
});

it('checks return types only on methods written in the declaration', function () {
    $Subject = directSubject('Acme\Planted\One\Subject', [
        'methods' => ['handle', 'inherited'],
        'returnTypes' => ['handle' => '?int'],
    ]);

    expect(directFailure(new HaveReturnType('int|null', on: 'HANDLE'), $Subject))->toBeNull()
        ->and(directFailure(new HaveReturnType('int|null', on: 'inherited'), $Subject))->toContain('Subject::inherited')
        ->and(directFailure(new HaveReturnType('string', on: 'handle'), $Subject))->toContain('Subject::handle');
});

it('fails closed when ancestors were not found', function () {
    $Subject = directSubject('Acme\Planted\One\Subject', [
        'parents' => ['Acme\Gone\Base'],
        'interfaces' => ['Acme\Gone\Contract'],
        'traits' => ['Acme\Gone\Helps'],
        'unresolved' => ['Acme\Gone\Base', 'Acme\Gone\Contract', 'Acme\Gone\Helps'],
    ]);

    $checks = [
        new Extend('Acme\Other\Base'),
        new ExtendNothing,
        new Implement('Acme\Other\Contract'),
        new UseTraits('Acme\Other\Helps'),
        new BeInvokable,
        new HaveNoConstructor,
        new HaveMethods('handle'),
        new HaveNoPublicMethodsBesides([]),
        new NotExtend('Acme\Other\Base'),
        new NotImplement('Acme\Other\Contract'),
    ];

    foreach ($checks as $Expectation) {
        $failure = directFailure($Expectation, $Subject);

        expect($failure)->not->toBeNull()
            ->and($failure)->toContain('ancestors that were not found');
    }

    // What the declaration itself says is still known.
    expect(directFailure(new Extend('Acme\Gone\Base'), $Subject))->toBeNull()
        ->and(directFailure(new Implement('Acme\Gone\Contract'), $Subject))->toBeNull()
        ->and(directFailure(new UseTraits('Acme\Gone\Helps'), $Subject))->toBeNull()
        ->and(directFailure(new NotExtend('Acme\Gone\Base'), $Subject))->toContain('extends Acme\Gone\Base')
        ->and(directFailure(new NotImplement('Acme\Gone\Contract'), $Subject))->toContain('implements Acme\Gone\Contract')
        ->and(directFailure(new BeOfKind(Kind::Class_), $Subject))->toBeNull()
        ->and(directFailure(new HavePrefix('Subject'), $Subject))->toBeNull();
});

it('reports unresolved ancestors in inherited expectations of a scanned class', function () {
    $files = oneFile('final class Subject extends \Acme\Gone\Base implements \Acme\Gone\Contract { use \Acme\Gone\Helps; }');

    expect(plantedOne($files, [new Extend('Acme\Gone\Base')]))
        ->toBe(['extend' => true])
        ->and(plantedOne($files, [new Extend('Acme\Other\Base')]))
        ->toBe(['extend' => false])
        ->and(plantedOne($files, [new ExtendNothing]))
        ->toBe(['extendNothing' => false])
        ->and(plantedOne($files, [new Implement('Acme\Gone\Contract')]))
        ->toBe(['implement' => true])
        ->and(plantedOne($files, [new Implement('Acme\Other\Contract')]))
        ->toBe(['implement' => false])
        ->and(plantedOne($files, [new UseTraits('Acme\Gone\Helps')]))
        ->toBe(['useTraits' => true])
        ->and(plantedOne($files, [new UseTraits('Acme\Other\Helps')]))
        ->toBe(['useTraits' => false]);
});

it('fails closed for inherited shape checks of a scanned class with unresolved ancestors', function () {
    $files = oneFile('final class Subject extends \Acme\Gone\Base implements \Acme\Gone\Contract { use \Acme\Gone\Helps; }');

    expect(plantedOne($files, [
        new BeInvokable,
        new HaveNoConstructor,
        new HaveMethods('handle'),
        new HaveNoPublicMethodsBesides([]),
    ]))->toBe([
        'beInvokable' => false,
        'haveNoConstructor' => false,
        'haveMethods' => false,
        'haveNoPublicMethodsBesides' => false,
    ])
        ->and(plantedOne($files, [
            new NotExtend('Acme\Other\Base'),
            new NotImplement('Acme\Other\Contract'),
            new BeFinal,
            new BeOfKind(Kind::Class_),
            new HavePrefix('Subject'),
        ]))->toBe([
            'notExtend' => false,
            'notImplement' => false,
            'beFinal' => true,
            'beOfKind' => true,
            'havePrefix' => true,
        ]);
});

it('does not count what PHP gives an enum as public methods', function () {
    $enum = fn (string $members): string => "enum Status: string {\n    case Active = 'active';\n$members\n}";
    $files = [
        'src/One/Subject.php' => "<?php\n\nnamespace Acme\Planted\One;\n\n".$enum('    public function label(): string { return $this->value; }'),
    ];
    $results = plantedOne($files, [
        new HaveNoPublicMethodsBesides(['LABEL']),
        new HaveMethods(['LABEL']),
        new BeOfKind(Kind::Enum, 'string'),
    ]);

    expect($results)->toBe([
        'haveNoPublicMethodsBesides' => true,
        'haveMethods' => true,
        'beOfKind' => true,
    ])->and(plantedOne($files, [new HaveNoPublicMethodsBesides([])])['haveNoPublicMethodsBesides'])->toBeFalse();
});

it('sees an enum invokable when it writes __invoke', function () {
    $header = "<?php\n\nnamespace Acme\Planted\One;\n\nenum Status: string {\n    case Active = 'active';\n";

    expect(plantedOne(['src/One/Subject.php' => $header."    public function __invoke(): void {}\n}"], [new BeInvokable]))
        ->toBe(['beInvokable' => true])
        ->and(plantedOne(['src/One/Subject.php' => $header."}\n"], [new BeInvokable]))
        ->toBe(['beInvokable' => false]);
});

it('resolves imported attributes and ignores inherited ones', function () {
    $support = [
        'src/Support/Mark.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\n#[\\Attribute]\nfinal class Mark {}\n",
        'src/Support/Base.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\n#[Mark]\nclass Base {}\n",
    ];
    $child = oneFile("use Acme\Planted\Support\Mark as Alias;\n\n#[Alias]\nfinal class Subject extends \\Acme\\Planted\\Support\\Base {}");
    $results = plantedOne([...$support, ...$child], [
        new HaveAttributes('\acme\planted\support\mark'),
        new NotHaveAttributes('Acme\Planted\Support\Mark'),
    ]);

    expect($results)->toBe([
        'haveAttributes' => true,
        'notHaveAttributes' => false,
    ]);

    $inherited = plantedOne(
        [...$support, ...oneFile('final class Subject extends \Acme\Planted\Support\Base {}')],
        [new HaveAttributes('Acme\Planted\Support\Mark'), new NotHaveAttributes('Acme\Planted\Support\Mark')],
    );

    expect($inherited)->toBe([
        'haveAttributes' => false,
        'notHaveAttributes' => true,
    ]);
});

it('includes inherited interfaces and Stringable', function () {
    $support = [
        'src/Support/BaseContract.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ninterface BaseContract {}\n",
        'src/Support/Contract.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ninterface Contract extends BaseContract {}\n",
    ];
    $class = oneFile('final class Subject implements \Acme\Planted\Support\Contract {}');
    $results = plantedOne([...$support, ...$class], [
        new Implement('Acme\Planted\Support\BaseContract'),
        new NotImplement('Acme\Planted\Support\BaseContract'),
    ]);

    expect($results)->toBe([
        'implement' => true,
        'notImplement' => false,
    ]);

    $stringable = oneFile('final class Subject { public function __toString(): string { return ""; } }');
    $results = plantedOne($stringable, [new Implement('Stringable'), new NotImplement('Stringable')]);

    expect($results)->toBe([
        'implement' => true,
        'notImplement' => false,
    ]);
});

it('resolves nested traits and trait adaptations', function () {
    $support = [
        'src/Support/Inner.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ntrait Inner { public function inner(): void {} }\n",
        'src/Support/Outer.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ntrait Outer { use Inner; }\n",
        'src/Support/Helps.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ntrait Helps { public function handle(): void {} }\n",
    ];
    $nested = oneFile('final class Subject { use \Acme\Planted\Support\Outer; }');
    $results = plantedOne([...$support, ...$nested], [
        new UseTraits('Acme\Planted\Support\Inner'),
        new HaveMethods('INNER'),
    ]);

    expect($results)->toBe([
        'useTraits' => true,
        'haveMethods' => true,
    ]);

    $protected = oneFile('final class Subject { use \Acme\Planted\Support\Helps { handle as protected; } }');
    $aliased = oneFile('final class Subject { use \Acme\Planted\Support\Helps { handle as renamed; } }');

    expect(plantedOne([...$support, ...$protected], [new HaveNoPublicMethodsBesides([]), new HaveMethods('handle')]))
        ->toBe(['haveNoPublicMethodsBesides' => true, 'haveMethods' => true])
        ->and(plantedOne([...$support, ...$aliased], [new HaveMethods('renamed')]))
        ->toBe(['haveMethods' => true]);
});

it('checks methods inherited from parents, interfaces and traits', function () {
    $support = [
        'src/Support/Base.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\nclass Base { public function base(): void {} }\n",
        'src/Support/Contract.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ninterface Contract { public function contract(): void; }\n",
        'src/Support/Helps.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ntrait Helps { public function helps(): void {} }\n",
    ];
    $class = oneFile('final class Subject extends \Acme\Planted\Support\Base implements \Acme\Planted\Support\Contract { use \Acme\Planted\Support\Helps; public function contract(): void {} }');

    expect(plantedOne([...$support, ...$class], [new HaveMethods(['BASE', 'CONTRACT', 'HELPS'])]))
        ->toBe(['haveMethods' => true]);
});

it('finds constructors inherited from parents and traits', function () {
    $support = [
        'src/Support/Base.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\nclass Base { public function __construct() {} }\n",
        'src/Support/Builds.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\ntrait Builds { public function __construct() {} }\n",
    ];

    expect(plantedOne([...$support, ...oneFile('final class Subject extends \Acme\Planted\Support\Base {}')], [new HaveNoConstructor]))
        ->toBe(['haveNoConstructor' => false])
        ->and(plantedOne([...$support, ...oneFile('final class Subject { use \Acme\Planted\Support\Builds; }')], [new HaveNoConstructor]))
        ->toBe(['haveNoConstructor' => false]);
});

it('checks own return types only and resolves imported types', function () {
    $support = [
        'src/Support/Thing.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\nfinal class Thing {}\n",
        'src/Support/Base.php' => "<?php\n\nnamespace Acme\Planted\Support;\n\nclass Base { public function handle(): string { return ''; } }\n",
    ];
    $own = oneFile("use Acme\\Planted\\Support\\Thing;\n\nfinal class Subject { public function handle(): ?Thing { return null; } }");
    expect(plantedOne([...$support, ...$own], [new HaveReturnType('\Acme\Planted\Support\Thing|null', on: 'HANDLE')]))
        ->toBe(['haveReturnType' => true])
        ->and(plantedOne([...$support, ...$own], [new HaveReturnType('?int', on: 'handle')]))
        ->toBe(['haveReturnType' => false]);

    $inherited = oneFile('final class Subject extends \Acme\Planted\Support\Base {}');
    expect(plantedOne([...$support, ...$inherited], [new HaveReturnType('string', on: 'handle')]))
        ->toBe(['haveReturnType' => false]);

    $untyped = oneFile('final class Subject { public function handle() {} }');
    expect(plantedOne($untyped, [new HaveReturnType('mixed', on: 'handle')]))
        ->toBe(['haveReturnType' => false]);
});
