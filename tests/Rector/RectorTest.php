<?php

use Pest\Rector\Set\PestSetList;
use Rector\TypeDeclaration\Rector\FunctionLike\AddClosureParamTypeFromIterableMethodCallRector;
use Symfony\Component\Process\Process;
use Tests\PhpStan\FixtureRuleTestCase;
use Tests\Project;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Exemption;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Expectations\ParametersOrdered;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Not;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\Rector\RectorRule;
use Zerotoprod\RatifyPlugins\Rector\RectorSet;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCall;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRector;

enum NoRectorLayer: string {}

/**
 * Has Rector write the shapes in a project of its own.
 *
 * @param  array<string, mixed>  $shapes
 * @param  list<string>  $classes  from its namespace, none of them final
 * @return array{list<string>, list<string>} those that Rector made final, and those that a rule that is to be fixed says are
 */
function madeFinal(array $shapes, array $classes): array
{
    $root = (string) realpath(sys_get_temp_dir()).'/shapes-'.bin2hex(random_bytes(8));

    foreach ($classes as $class) {
        $file = "$root/src/".str_replace('\\', '/', $class).'.php';
        is_dir(dirname($file)) || mkdir(dirname($file), recursive: true);
        file_put_contents($file, '<?php namespace Acme\Planted\\'.str_replace('/', '\\', dirname(str_replace('\\', '/', $class))).'; class '.basename($file, '.php').' {}');
    }

    file_put_contents("$root/rector.php", sprintf(
        "<?php\nenum NoRectorLayer: string {}\n\$Architecture = new %s(%s, NoRectorLayer::class, 'Acme\\Planted', 'src', %s, plugins: [new %s, new %s(['src'])]);\nreturn \$Architecture->plugin(%5\$s::class)->configure(\$Architecture)->withoutParallel()->withCache(%2\$s.'/cache');",
        '\\'.Architecture::class,
        var_export($root, true),
        var_export($shapes, true),
        '\\'.PestArch::class,
        '\\'.Rector::class,
    ));

    try {
        new Process([PHP_BINARY, 'vendor/bin/rector', 'process', "--config=$root/rector.php", '--no-progress-bar'], Project::root(), timeout: 120)->mustRun();
        $Architecture = new Architecture($root, NoRectorLayer::class, 'Acme\Planted', 'src', $shapes, plugins: [new PestArch, new Rector(['src'])]);
        $written = array_filter($classes, fn (string $class): bool => str_contains((string) file_get_contents("$root/src/".str_replace('\\', '/', $class).'.php'), 'final class'));
        $held = [];

        foreach ($Architecture->resolution()->bound() as $Bound) {
            if ($Bound->Expectation instanceof IsFinal && $Bound->Rule->fix) {
                $held[] = (string) $Bound->Subject->class;
            }
        }
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }

    $held = array_map(fn (string $class): string => substr($class, strlen('Acme\Planted\\')), $held);
    $written = array_values($written);
    sort($held);
    sort($written);

    return [$written, $held];
}

it('writes what the rules say, and nothing else', function (array $shapes, array $classes, array $final) {
    expect(madeFinal($shapes, array_values($classes)))->toBe([$final, $final]);
})->with([
    'a class that is exempt in its folder, which a pattern covers too' => [
        ['Acme\Planted\Systems\<System>' => ['final' => true], 'Acme\Planted\Systems\One' => ['final' => true, 'except' => ['final' => ['Acme\Planted\Systems\One\Open']]]],
        ['Systems\One\Closed', 'Systems\One\Open', 'Systems\Two\Other'],
        ['Systems\One\Closed', 'Systems\Two\Other'],
    ],
]);

/**
 * What the rules of these shapes have Rector write for classes that are in these namespaces.
 *
 * @param  array<string, mixed>  $shapes
 * @param  list<string>  $classes  from `Acme\Planted`
 * @param  list<Exemption>  $exemptions
 * @return array<string, mixed> by class, from `Acme\Planted`
 */
function askedToWrite(array $shapes, array $classes, array $exemptions = []): array
{
    $root = (string) realpath(sys_get_temp_dir()).'/classes-'.bin2hex(random_bytes(8));

    foreach ($classes as $class) {
        $file = "$root/src/".str_replace('\\', '/', $class).'.php';
        is_dir(dirname($file)) || mkdir(dirname($file), recursive: true);
        file_put_contents($file, '<?php namespace Acme\Planted\\'.substr($class, 0, (int) strrpos($class, '\\')).'; class '.basename($file, '.php').' {}');
    }

    try {
        $Architecture = new Architecture($root, NoRectorLayer::class, 'Acme\Planted', 'src', $shapes, exemptions: $exemptions, plugins: [new PestArch, new Rector(['src'])]);
        $written = [];

        foreach ($Architecture->plugin(Rector::class)->classes($Architecture) as $class => $its) {
            $written[substr($class, strlen('Acme\Planted\\'))] = $its;
        }

        return $written;
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }
}

it('settles which shape says what of each class', function (array $shapes, array $written) {
    $classes = ['Actions\One', 'Actions\LeftAlone', 'Actions\Drafts\Draft', 'Actions\Mutable\Count', 'Clients\Google\Client', 'Clients\Legacy\Client'];

    expect(askedToWrite($shapes, $classes))->toBe($written);
})->with([
    'the most specific wins, option by option' => [
        ['Acme\Planted\Actions\Mutable' => ['readonly' => false], 'Acme\Planted\Actions' => ['final' => true, 'readonly' => true]],
        [
            'Actions\Drafts\Draft' => ['final' => true, 'readonly' => true], 'Actions\LeftAlone' => ['final' => true, 'readonly' => true],
            'Actions\Mutable\Count' => ['final' => true], 'Actions\One' => ['final' => true, 'readonly' => true],
        ],
    ],
    'exceptions, whole and by option, of a class and of a folder' => [
        ['Acme\Planted\Actions' => ['final' => true, 'readonly' => true, 'except' => [
            'Acme\Planted\Actions\LeftAlone', 'readonly' => ['Acme\Planted\Actions\Drafts', 'Acme\Planted\Actions\Mutable\Count'],
        ]]],
        ['Actions\Drafts\Draft' => ['final' => true], 'Actions\Mutable\Count' => ['final' => true], 'Actions\One' => ['final' => true, 'readonly' => true]],
    ],
    'a folder written out, over a pattern' => [
        ['Acme\Planted\Clients\<System>' => ['final' => true], 'Acme\Planted\Clients\Legacy' => ['final' => false]],
        ['Clients\Google\Client' => ['final' => true]],
    ],
]);

it('writes nothing that a class is exempt from', function () {
    $exemptions = [new Exemption(['rule:Acme\Planted\Actions.final'], ['Acme\Planted\Actions\LeftAlone'], 'A test.')];

    expect(askedToWrite(['Acme\Planted\Actions' => ['final' => true]], ['Actions\One', 'Actions\LeftAlone'], $exemptions))->toBe(['Actions\One' => ['final' => true]]);
});

it('gives each option that it writes to the class that is asked it', function () {
    $written = askedToWrite([
        'Acme\Planted\Models' => ['traits' => ['One', 'Two'], 'attributes' => ['Mark']],
        'Acme\Planted\Pages' => ['parameters' => ['inject' => ['Acme\Planted\Models' => 'Give'], 'order' => ['Give', 'Take']]],
    ], ['Models\User', 'Pages\Show']);

    expect($written)->toBe([
        'Models\User' => ['attributes' => ['Mark'], 'traits' => ['One', 'Two']],
        'Pages\Show' => ['parameters' => ['inject' => ['Acme\Planted\Models' => 'Give'], 'order' => ['Give', 'Take']]],
    ]);
});

/** @param  list<Plugin>  $plugins */
function rectorArchitecture(array $plugins): Architecture
{
    return new Architecture(FixtureRuleTestCase::root(), NoRectorLayer::class, 'Acme\Fixture', 'app', ['Acme\Fixture\Models' => ['final' => true]], plugins: [new PestArch, new Rector(['app']), ...$plugins]);
}

it('writes nothing for a file without a class', function () {
    $root = (string) realpath(sys_get_temp_dir()).'/classes-'.bin2hex(random_bytes(8));
    mkdir("$root/src/Helpers", recursive: true);
    file_put_contents("$root/src/Helpers/functions.php", '<?php namespace Acme\Planted\Helpers; function one(): void {}');

    try {
        $Architecture = new Architecture($root, NoRectorLayer::class, 'Acme\Planted', 'src', plugins: [new PestArch, new Rector(['src'])], rules: [new Rule('finals', new Not(new Implementing('Countable')), [new IsFinal], 'So.')]);

        expect($Architecture->plugin(Rector::class)->classes($Architecture))->toBeEmpty();
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }
});

it('configures Rector with the shapes, the rules and the sets', function () {
    $Architecture = rectorArchitecture([
        new RectorRule(AddClosureParamTypeFromIterableMethodCallRector::class),
        new ReplaceFuncCall([['function' => 'trim', 'class' => 'Acme\Fixture\Helpers\Money', 'method' => 'of']]),
        new RectorSet(PestSetList::CODING_STYLE),
    ]);
    $Rector = $Architecture->plugin(Rector::class);

    // It says nothing of what it was given, and refuses what it does not take.
    $Rector->configure($Architecture);

    expect($Rector->owns(ReplaceFuncCallWithStaticCallRector::class, $Architecture))->toBeTrue()
        ->and($Rector->owns('rector', $Architecture))->toBeFalse()
        ->and($Rector->exclusions())->toBeEmpty()
        ->and($Rector->settings($Architecture))->toBe([
            'paths' => ['app'],
            'rules' => [
                AddClosureParamTypeFromIterableMethodCallRector::class => [],
                ReplaceFuncCallWithStaticCallRector::class => ['replacements' => [['function' => 'trim', 'class' => 'Acme\Fixture\Helpers\Money', 'method' => 'of']]],
            ],
            'sets' => [PestSetList::CODING_STYLE],
        ]);
});

it('refuses to configure a rule that takes nothing', function () {
    $Architecture = rectorArchitecture([new RectorRule(AddClosureParamTypeFromIterableMethodCallRector::class, ['one'])]);

    expect(fn () => $Architecture->plugin(Rector::class)->configure($Architecture))->toThrow(InvalidArgumentException::class, 'takes no configuration');
});

it('refuses a rule that only it could check, and is not to fix', function () {
    $Rule = new Rule('ordered', new In('Acme\Planted'), [new ParametersOrdered(['First'])], 'So.', fix: false, optional: true);
    $root = (string) realpath(sys_get_temp_dir()).'/classes-'.bin2hex(random_bytes(8));
    mkdir("$root/src", recursive: true);

    try {
        expect(fn () => new Architecture($root, NoRectorLayer::class, 'Acme\Planted', 'src', plugins: [new PestArch, new Rector(['src'])], rules: [$Rule]))
            ->toThrow(InvalidArgumentException::class, 'No tool checks that ordered expects');
    } finally {
        new Process(['rm', '-rf', $root])->run();
    }
});
