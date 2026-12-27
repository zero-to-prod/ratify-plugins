<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\Coverage;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

/**
 * Each option of a shape, in a folder of its own: what is held to it, and a file that breaks it beside one that keeps it. In a file, `%s` is the namespace of the folder.
 *
 * @return array<string, array{array<string, mixed>, string, string}>
 */
function plantedOptions(): array
{
    $support = 'Acme\Planted\Support';
    $class = fn (string $declaration): string => "<?php\n\nnamespace %s;\n\n$declaration\n";
    $empty = $class('final class Subject {}');

    return [
        'Classes' => [['kind' => 'class'], $class('interface Subject {}'), $empty],
        'StringEnums' => [['kind' => 'string enum'], $class('enum Subject { case one; }'), $class("enum Subject: string { case one = 'one'; }")],
        'Finals' => [['final' => true], $class('class Subject {}'), $empty],
        'Readonlys' => [['readonly' => true], $empty, $class('final readonly class Subject {}')],
        'Children' => [['extends' => "$support\\Base"], $empty, $class("final class Subject extends \\$support\\Base {}")],
        'Orphans' => [['extends' => false], $class("final class Subject extends \\$support\\Base {}"), $empty],
        'Signed' => [['implements' => "$support\\Contract"], $empty, $class("final class Subject implements \\$support\\Contract {}")],
        'Traited' => [['traits' => ["$support\\Helps"]], $empty, $class("final class Subject { use \\$support\\Helps; }")],
        'Marked' => [['attributes' => ["$support\\Mark"]], $empty, $class("#[\\$support\\Mark]\nfinal class Subject {}")],
        'Unmarked' => [['withoutAttributes' => ["$support\\Mark"]], $class("#[\\$support\\Mark]\nfinal class Subject {}"), $empty],
        'Suffixed' => [['suffix' => 'Thing'], $empty, $class('final class SubjectThing {}')],
        'Unsuffixed' => [['withoutSuffix' => 'Old'], $class('final class SubjectOld {}'), $empty],
        'Invokables' => [['invokable' => true], $empty, $class('final class Subject { public function __invoke(): void {} }')],
        'Unbuilt' => [['constructor' => false], $class('final class Subject { public function __construct() {} }'), $empty],
        'Methods' => [['methods' => ['handle']], $empty, $class('final class Subject { public function handle(): void {} }')],
        'PublicMethods' => [
            ['publicMethods' => ['__invoke']],
            $class('final class Subject { public function __invoke(): void {} public function other(): void {} }'),
            $class('final class Subject { public function __invoke(): void {} private function other(): void {} }'),
        ],
        'MayUse' => [['mayUse' => [$support]], $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $class("final class Subject { public ?\\$support\\Base \$one; }")],
        'NotFolder' => [['mayNotUse' => ['Acme\Planted\Other']], $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $empty],
        'NotGlob' => [['mayNotUse' => ['Acme\Planted\Other\Else*']], $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $empty],
        'NotVendor' => [['mayNotUse' => ['Symfony\Component\Process']], $class('final class Subject { public ?\Symfony\Component\Process\Process $one; }'), $empty],
        'NotFunction' => [['mayNotUse' => ['sleep']], $class('final class Subject { public function one(): void { sleep(1); } }'), $empty],
        'UsedByUsers' => [['usedOnlyBy' => ['Acme\Planted\Users']], $empty, $empty],
        'UsedByNone' => [['usedOnlyBy' => []], $empty, $empty],
    ];
}

/**
 * The shapes of the options, and of what asks something of more than its own folder.
 *
 * @return array<string, array<string, mixed>>
 */
function plantedShapeDefinition(): array
{
    $shapes = [
        'Acme\Planted\Support' => [],
        'Acme\Planted\Other' => [],
        // Only the broken project has what these two hold.
        'Acme\Planted\Users' => ['optional' => true],
        'Acme\Planted\Strays' => ['optional' => true],
        'Acme\Planted\Returning' => ['returns' => 'string'],
        'Acme\Planted\OnlyKind' => ['kind' => 'enum', 'onlyHere' => ['kind']],
        'Acme\Planted\OnlyParent' => ['extends' => 'Acme\Planted\Support\Kept', 'onlyHere' => ['extends']],
        'Acme\Planted\OnlyContract' => ['implements' => 'Countable', 'onlyHere' => ['implements']],
        'Acme\Planted\OnlySuffix' => ['suffix' => 'Owned', 'onlyHere' => ['suffix']],
        'Acme\Planted\Named' => ['classes' => ['Subject' => ['final' => true]]],
        'Acme\Planted\Excepted' => ['final' => true, 'except' => ['Acme\Planted\Excepted\Open']],
        'Acme\Planted\Empty' => [],
        'Acme\Planted\Systems\<System>' => [],
    ];

    foreach (plantedOptions() as $folder => [$shape]) {
        $shapes["Acme\\Planted\\$folder"] = $shape;
    }

    return $shapes;
}

/** @return array<string, string> a project that keeps every option, or one that breaks every option */
function plantedShapeProject(bool $isBroken): array
{
    $files = [];
    $plant = function (string $folder, string $code) use (&$files): void {
        preg_match('/^(?:(?:final|readonly|abstract) )*(?:class|enum|interface|trait) (\w+)/m', $code, $name) === 1 || throw new LogicException("Nothing is declared in: $code");
        $files["src/$folder/$name[1].php"] = sprintf($code, 'Acme\Planted\\'.str_replace('/', '\\', $folder));
    };
    $class = fn (string $declaration): string => "<?php\n\nnamespace %s;\n\n$declaration\n";

    foreach (plantedOptions() as $folder => [, $broken, $kept]) {
        $plant($folder, $isBroken ? $broken : $kept);
    }

    foreach (['abstract class Base {}', 'abstract class Kept {}', 'interface Contract {}', 'trait Helps {}', '#[\Attribute]'."\n".'final class Mark {}'] as $declaration) {
        $plant('Support', $class($declaration));
    }

    $plant('Other', $class('final class Elsewhere {}'));
    $plant('Returning', $class('final class Subject { public function __invoke(): '.($isBroken ? 'int { return 1; }' : "string { return ''; }").' }'));
    $plant('OnlyKind', $class('enum Subject { case one; }'));
    $plant('OnlyParent', $class('final class Subject extends \Acme\Planted\Support\Kept {}'));
    $plant('OnlyContract', $class('final class Subject implements \Countable { public function count(): int { return 0; } }'));
    $plant('OnlySuffix', $class('final class SubjectOwned {}'));
    $plant('Named', $class(($isBroken ? '' : 'final ').'class Subject {}'));
    $plant('Excepted', $class('class Open {}'));
    $plant('Excepted', $class(($isBroken ? '' : 'final ').'class Closed {}'));

    if (! $isBroken) {
        $plant('Empty', $class('final class Subject {}'));
        $plant('Systems/One', $class('final class Subject {}'));

        return $files;
    }

    $plant('Users', $class('final class Allowed {}'));
    // What uses those that only some, or none, may use.
    $plant('Strays', $class('final class UsesThem { public ?\Acme\Planted\UsedByUsers\Subject $one; public ?\Acme\Planted\UsedByNone\Subject $two; }'));
    // What has what only one folder may have.
    $plant('Strays', $class('enum Kind { case one; }'));
    $plant('Strays', $class('final class Parented extends \Acme\Planted\Support\Kept {}'));
    $plant('Strays', $class('final class Contracted implements \Countable { public function count(): int { return 0; } }'));
    $plant('Strays', $class('final class SuffixedOwned {}'));
    $plant('Unshaped', $class('final class Subject {}'));

    return $files;
}

/** @return array<string, bool> every test of the shapes, as it ends in the project that breaks them or the one that keeps them */
function plantedShapeResults(bool $isBroken): array
{
    $passes = ! $isBroken;
    $results = [];

    foreach (plantedOptions() as $folder => [$shape]) {
        $results["Acme\\Planted\\$folder.".array_key_first($shape)] = $passes;
    }

    $results += [
        'Acme\Planted\Returning.returns' => $passes,
        'Acme\Planted\OnlyKind.kind' => true,
        'Acme\Planted\OnlyParent.extends' => true,
        'Acme\Planted\OnlyContract.implements' => true,
        'Acme\Planted\OnlySuffix.suffix' => true,
        'Acme\Planted\OnlyKind.onlyHere.kind' => $passes,
        'Acme\Planted\OnlyParent.onlyHere.extends' => $passes,
        'Acme\Planted\OnlyContract.onlyHere.implements' => $passes,
        'Acme\Planted\OnlySuffix.onlyHere.suffix' => $passes,
        'Acme\Planted\Named.classes.Subject.final' => $passes,
        'Acme\Planted\Excepted.final' => $passes,
        'it has every folder accounted for' => $passes,
        'it loads every class' => true,
        // Without its class, `except` names what is not there, and only optional shapes are without it.
        'it names only what is there' => true,
    ];

    ksort($results);

    return $results;
}

it('passes and fails each option of a shape, and checks each folder', function (bool $isBroken) {
    $results = PlantedProject::results(plantedShapeProject($isBroken), [new PestArch], shapes: plantedShapeDefinition());
    ksort($results);

    expect($results)->toBe(plantedShapeResults($isBroken));
})->with(['a project that keeps them' => false, 'a project that breaks them' => true]);

it('fails when an exception names what is not there', function () {
    $results = PlantedProject::results(
        ['src/Excepted/Closed.php' => "<?php\n\nnamespace Acme\Planted\Excepted;\n\nfinal class Closed {}\n"],
        [new PestArch],
        shapes: ['Acme\Planted\Excepted' => ['final' => true, 'except' => ['Acme\Planted\Excepted\Gone']]],
    );

    expect($results['it names only what is there'])->toBeFalse();
});

/* One test says all that is wrong with the folders, so that each is planted alone to show that it fails. */
it('fails for what is wrong with a folder', function (array $files, array $shapes) {
    $results = PlantedProject::results(
        ['src/Kept/Subject.php' => "<?php\n\nnamespace Acme\Planted\Kept;\n\nfinal class Subject {}\n", ...$files],
        [new PestArch],
        shapes: ['Acme\Planted\Kept' => [], ...$shapes],
    );

    expect($results['it has every folder accounted for'])->toBeFalse();
})->with([
    'a folder without classes' => [[], ['Acme\Planted\Empty' => []]],
    'a pattern that finds no folder' => [[], ['Acme\Planted\Systems\<System>' => []]],
    'a folder without a shape' => [['src/Unshaped/Subject.php' => "<?php\n\nnamespace Acme\Planted\Unshaped;\n\nfinal class Subject {}\n"], []],
    'a named class that is not there' => [[], ['Acme\Planted\Kept' => ['classes' => ['Gone' => ['final' => true]]]]],
]);

it('checks the folders that a project says are accounted for', function (string $folder, bool $passes) {
    $results = PlantedProject::results(
        ['src/Kept/Subject.php' => "<?php\n\nnamespace Acme\Planted\Kept;\n\nfinal class Subject {}\n"],
        [new PestArch],
        shapes: ['Acme\Planted\Kept' => []],
        coverage: [new Coverage($folder)],
    );

    expect($results['it has every folder accounted for'])->toBe($passes);
})->with(['one that is there' => ['Acme\Planted\Kept', true], 'one that is not' => ['Acme\Planted\Gone', false]]);

/* Pest lets a folder use itself. A folder that is held whole still may, and one with a class left out may not. */
