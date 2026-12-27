<?php

use Pest\Rector\Set\PestSetList;
use Rector\TypeDeclaration\Rector\FunctionLike\AddClosureParamTypeFromIterableMethodCallRector;
use Symfony\Component\Process\Process;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\Except;
use Zerotoprod\Ratify\Exemption;
use Zerotoprod\Ratify\Expectations\HasAttributes;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Expectations\IsReadonly;
use Zerotoprod\Ratify\Expectations\ParametersInjected;
use Zerotoprod\Ratify\Expectations\ParametersOrdered;
use Zerotoprod\Ratify\Expectations\UsesTraits;
use Zerotoprod\Ratify\ExternalTool;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Not;
use Zerotoprod\Ratify\Shape;
use Zerotoprod\Ratify\Without;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\Rector\RectorRule;
use Zerotoprod\RatifyPlugins\Rector\RectorSet;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCall;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRector;

/**
 * What these shapes have Rector write for classes that are in these namespaces.
 *
 * @param  array<Shape|Exemption|ExternalTool>  $define
 * @param  list<string>  $classes  from `Acme\Planted`
 * @return array<string, mixed> by class, from `Acme\Planted`
 */
function askedToWrite(array $define, array $classes): array
{
    $root = (string) realpath(sys_get_temp_dir()).'/classes-'.bin2hex(random_bytes(8));

    foreach ($classes as $class) {
        $file = "$root/src/".str_replace('\\', '/', $class).'.php';
        is_dir(dirname($file)) || mkdir(dirname($file), recursive: true);
        file_put_contents($file, '<?php namespace Acme\Planted\\'.substr($class, 0, (int) strrpos($class, '\\')).'; class '.basename($file, '.php').' {}');
    }

    try {
        $Ratify = new Ratify($root, [new Rector(['src']), ...array_values($define)], ['Acme\Planted' => 'src']);
        $written = [];

        foreach ($Ratify->tool(Rector::class)->classes($Ratify) as $class => $its) {
            $written[substr($class, strlen('Acme\Planted\\'))] = $its;
        }

        return $written;
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }
}

/** What checks what Rector only fixes. */
function checker(): ExternalTool
{
    return new ExternalTool('checker', supports: [IsFinal::class, IsReadonly::class, UsesTraits::class, HasAttributes::class], paths: ['src', 'app']);
}

it('settles which shape says what of each class', function (array $shapes, array $written) {
    $classes = ['Actions\One', 'Actions\LeftAlone', 'Actions\Drafts\Draft', 'Actions\Mutable\Count', 'Clients\Google\Client', 'Clients\Legacy\Client'];

    expect(askedToWrite([checker(), ...$shapes], $classes))->toBe($written);
})->with([
    'the most specific wins, expectation by expectation' => [
        fn (): array => [new Shape('Acme\Planted\Actions\Mutable', without: new Without(IsReadonly::class, 'So.')), new Shape('Acme\Planted\Actions', [new IsFinal, new IsReadonly])],
        [
            'Actions\Drafts\Draft' => ['final' => true, 'readonly' => true], 'Actions\LeftAlone' => ['final' => true, 'readonly' => true],
            'Actions\Mutable\Count' => ['final' => true], 'Actions\One' => ['final' => true, 'readonly' => true],
        ],
    ],
    'exceptions, whole and by expectation, of a class and of a folder' => [
        fn (): array => [new Shape('Acme\Planted\Actions', [new IsFinal, new IsReadonly], except: [
            new Except('Acme\Planted\Actions\LeftAlone', 'So.'),
            new Except(['Acme\Planted\Actions\Drafts', 'Acme\Planted\Actions\Mutable\Count'], 'So.', of: IsReadonly::class),
        ])],
        ['Actions\Drafts\Draft' => ['final' => true], 'Actions\Mutable\Count' => ['final' => true], 'Actions\One' => ['final' => true, 'readonly' => true]],
    ],
    'a folder written out, over a pattern' => [
        fn (): array => [new Shape('Acme\Planted\Clients\<System>', new IsFinal), new Shape('Acme\Planted\Clients\Legacy', without: new Without(IsFinal::class, 'So.'))],
        ['Clients\Google\Client' => ['final' => true]],
    ],
]);

it('writes nothing that a class is exempt from', function () {
    $define = [checker(), new Shape('Acme\Planted\Actions', new IsFinal), new Exemption(IsFinal::class, 'Acme\Planted\Actions\LeftAlone', 'A test.')];

    expect(askedToWrite($define, ['Actions\One', 'Actions\LeftAlone']))->toBe(['Actions\One' => ['final' => true]]);
});

it('gives each expectation that it writes to the class that is asked it', function () {
    $written = askedToWrite([
        checker(),
        new Shape('Acme\Planted\Models', [new UsesTraits('One', 'Two'), new HasAttributes('Mark')]),
        new Shape('Acme\Planted\Pages', [new ParametersInjected(['Acme\Planted\Models' => 'Give']), new ParametersOrdered('Give', 'Take')]),
    ], ['Models\User', 'Pages\Show']);

    expect($written)->toBe([
        'Models\User' => ['attributes' => ['Mark'], 'traits' => ['One', 'Two']],
        'Pages\Show' => ['parameters' => ['inject' => ['Acme\Planted\Models' => 'Give'], 'order' => ['Give', 'Take']]],
    ]);
});

/** @param  list<Contribution|Preset|Exemption>  $contributions */
function rectorDefinition(array $contributions): Ratify
{
    return new Ratify(
        FixtureRuleTestCase::root(),
        [checker(), new Shape('Acme\Fixture\Models', new IsFinal), new Rector(['app']), ...$contributions],
        ['Acme\Fixture' => 'app'],
    );
}

it('writes nothing for a class without a name', function () {
    $root = (string) realpath(sys_get_temp_dir()).'/classes-'.bin2hex(random_bytes(8));
    mkdir("$root/src/Helpers", recursive: true);
    file_put_contents("$root/src/Helpers/functions.php", '<?php namespace Acme\Planted\Helpers; function one(): object { return new class {}; }');

    try {
        $Ratify = new Ratify($root, [checker(), new Rector(['src']), new Rule('finals', new Not(new Implementing('Countable')), [new IsFinal], 'So.')], ['Acme\Planted' => 'src']);

        expect($Ratify->tool(Rector::class)->classes($Ratify))->toBeEmpty();
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }
});

it('configures Rector with what is asked, the rules and the sets', function () {
    $Ratify = rectorDefinition([
        new RectorRule(AddClosureParamTypeFromIterableMethodCallRector::class),
        new ReplaceFuncCall([['function' => 'trim', 'class' => 'Acme\Fixture\Helpers\Money', 'method' => 'of']]),
        new RectorSet(PestSetList::CODING_STYLE),
    ]);
    $Rector = $Ratify->tool(Rector::class);

    // It says nothing of what it was given, and refuses what it does not take.
    $Rector->configure($Ratify);

    expect($Rector->owns(ReplaceFuncCallWithStaticCallRector::class, $Ratify))->toBeTrue()
        ->and($Rector->owns('rector', $Ratify))->toBeFalse()
        ->and($Rector->settings($Ratify))->toBe(['paths' => ['app']])
        ->and($Rector->reaches('app/One.php'))->toBeTrue()
        ->and($Rector->reaches('routes/web.php'))->toBeFalse();
});

it('refuses to configure a rule that takes nothing', function () {
    $Ratify = rectorDefinition([new RectorRule(AddClosureParamTypeFromIterableMethodCallRector::class, ['one'])]);

    expect(fn () => $Ratify->tool(Rector::class)->configure($Ratify))->toThrow(InvalidArgumentException::class, 'takes no configuration');
});

it('refuses a rule that only it could check, and is not to fix', function () {
    $Rule = new Rule('ordered', new In('Acme\Fixture'), [new ParametersOrdered(['First'])], 'So.', fix: false);
    $Ratify = new Ratify(FixtureRuleTestCase::root(), [new Rector(['app']), $Rule], ['Acme\Fixture' => 'app']);

    expect(fn () => $Ratify->tool(Rector::class)->configure($Ratify))->toThrow(InvalidArgumentException::class, 'Nothing checks ordered');
});

it('skips what is planted, and each rule of Rector where it is exempt', function () {
    $Ratify = rectorDefinition([new Exemption(AddClosureParamTypeFromIterableMethodCallRector::class, 'app/Helpers', 'A test.')]);

    expect($Ratify->tool(Rector::class)->skip($Ratify))->toBe([AddClosureParamTypeFromIterableMethodCallRector::class => ["$Ratify->root/app/Helpers"]]);
});
