<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\ClassesIn;
use Zerotoprod\Ratify\Except;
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
use Zerotoprod\Ratify\Expectations\UseOnly;
use Zerotoprod\Ratify\Expectations\UseTraits;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

/**
 * Each expectation, in a folder of its own: what is held to it, and a file that breaks it beside one that keeps it. In a file, `%s` is the namespace of the folder.
 *
 * @return array<string, array{Expectation, string, string}>
 */
function plantedExpectations(): array
{
    $support = 'Acme\Planted\Support';
    $class = fn (string $declaration): string => "<?php\n\nnamespace %s;\n\n$declaration\n";
    $empty = $class('final class Subject {}');

    return [
        'Classes' => [new BeOfKind(Kind::Class_), $class('interface Subject {}'), $empty],
        'StringEnums' => [new BeOfKind(Kind::Enum, 'string'), $class('enum Subject { case one; }'), $class("enum Subject: string { case one = 'one'; }")],
        'Finals' => [new BeFinal, $class('class Subject {}'), $empty],
        'Readonlys' => [new BeReadonly, $empty, $class('final readonly class Subject {}')],
        'Children' => [new Extend("$support\\Base"), $empty, $class("final class Subject extends \\$support\\Base {}")],
        'Orphans' => [new ExtendNothing, $class("final class Subject extends \\$support\\Base {}"), $empty],
        'Signed' => [new Implement("$support\\Contract"), $empty, $class("final class Subject implements \\$support\\Contract {}")],
        'Traited' => [new UseTraits("$support\\Helps"), $empty, $class("final class Subject { use \\$support\\Helps; }")],
        'Marked' => [new HaveAttributes("$support\\Mark"), $empty, $class("#[\\$support\\Mark]\nfinal class Subject {}")],
        'Unmarked' => [new NotHaveAttributes("$support\\Mark"), $class("#[\\$support\\Mark]\nfinal class Subject {}"), $empty],
        'Prefixed' => [new HavePrefix('Thing'), $empty, $class('final class ThingSubject {}')],
        'Suffixed' => [new HaveSuffix('Thing'), $empty, $class('final class SubjectThing {}')],
        'Unsuffixed' => [new NotHaveSuffix('Old'), $class('final class SubjectOld {}'), $empty],
        'Invokables' => [new BeInvokable, $empty, $class('final class Subject { public function __invoke(): void {} }')],
        'Unbuilt' => [new HaveNoConstructor, $class('final class Subject { public function __construct() {} }'), $empty],
        'Methods' => [new HaveMethods('handle'), $empty, $class('final class Subject { public function handle(): void {} }')],
        'PublicMethods' => [
            new HaveNoPublicMethodsBesides('__invoke'),
            $class('final class Subject { public function __invoke(): void {} public function other(): void {} }'),
            $class('final class Subject { public function __invoke(): void {} private function other(): void {} }'),
        ],
        'MayUse' => [new UseOnly($support), $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $class("final class Subject { public ?\\$support\\Base \$one; }")],
        'NotFolder' => [new NotUse('Acme\Planted\Other'), $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $empty],
        'NotGlob' => [new NotUse('Acme\Planted\Other\Else*'), $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $empty],
        'NotVendor' => [new NotUse('Symfony\Component\Process'), $class('final class Subject { public ?\Symfony\Component\Process\Process $one; }'), $empty],
        'NotFunction' => [new NotUse('sleep'), $class('final class Subject { public function one(): void { sleep(1); } }'), $empty],
        'UsedByUsers' => [new BeUsedOnlyBy('Acme\Planted\Users'), $empty, $empty],
        'UsedByNone' => [new BeUsedOnlyBy, $empty, $empty],
        'IntEnums' => [new BeOfKind(Kind::Enum, 'int'), $class('enum Subject { case one; }'), $class('enum Subject: int { case one = 1; }')],
        'NoEnums' => [new NotBeOfKind(Kind::Enum), $class('enum Subject { case one; }'), $empty],
        'NoParents' => [new NotExtend("$support\\Base"), $class("final class Subject extends \\$support\\Base {}"), $empty],
        'NoContract' => [new NotImplement("$support\\Contract"), $class("final class Subject implements \\$support\\Contract {}"), $empty],
        'Returning' => [new HaveReturnType('string', on: 'handle'), $class('final class Subject { public function handle(): int { return 1; } }'), $class("final class Subject { public function handle(): string { return ''; } }")],
    ];
}

/** @return array<string, string> a project that keeps every expectation, or one that breaks every one */
function plantedShapeProject(bool $isBroken): array
{
    $files = [];
    $plant = function (string $folder, string $code) use (&$files): void {
        preg_match('/^(?:(?:final|readonly|abstract) )*(?:class|enum|interface|trait) (\w+)/m', $code, $name) === 1 || throw new LogicException("Nothing is declared in: $code");
        $files["src/$folder/$name[1].php"] = sprintf($code, 'Acme\Planted\\'.str_replace('/', '\\', $folder));
    };
    $class = fn (string $declaration): string => "<?php\n\nnamespace %s;\n\n$declaration\n";

    foreach (plantedExpectations() as $folder => [, $broken, $kept]) {
        $plant($folder, $isBroken ? $broken : $kept);
    }

    foreach (['abstract class Base {}', 'interface Contract {}', 'trait Helps {}', '#[\Attribute]'."\n".'final class Mark {}'] as $declaration) {
        $plant('Support', $class($declaration));
    }

    $plant('Other', $class('final class Elsewhere {}'));
    $plant('Excepted', $class('class Open {}'));
    $plant('Excepted', $class(($isBroken ? '' : 'final ').'class Closed {}'));

    if ($isBroken) {
        $plant('Users', $class('final class Allowed {}'));
        // What uses those that only some, or none, may use.
        $plant('Strays', $class('final class UsesThem { public ?\Acme\Planted\UsedByUsers\Subject $one; public ?\Acme\Planted\UsedByNone\Subject $two; }'));
    }

    return $files;
}

/** @return list<ClassesIn> */
function plantedShapes(): array
{
    $shapes = [new ClassesIn('Acme\Planted\Excepted', must: new BeFinal, except: new Except('Acme\Planted\Excepted\Open', 'So.'))];

    foreach (plantedExpectations() as $folder => [$Expectation]) {
        $shapes[] = new ClassesIn("Acme\\Planted\\$folder", must: $Expectation);
    }

    return $shapes;
}

it('passes and fails each expectation', function (bool $isBroken) {
    $results = PlantedProject::results(plantedShapeProject($isBroken), [new PestArch, ...plantedShapes()]);
    $expected = ['it has no problems in the definition' => true, 'it loads every class' => true, 'Acme\Planted\Excepted.beFinal' => ! $isBroken];

    foreach (plantedExpectations() as $folder => [$Expectation]) {
        $expected["Acme\\Planted\\$folder.{$Expectation::name()}"] = ! $isBroken;
    }

    ksort($results);
    ksort($expected);

    expect($results)->toBe($expected);
})->with(['a project that keeps them' => false, 'a project that breaks them' => true]);

it('asks the names of the folders below a namespace', function (string $folder, bool $isKept) {
    $namespace = 'Acme\Planted\Nests\\'.str_replace('/', '\\', $folder);
    $results = PlantedProject::results(
        ["src/Nests/$folder/Subject.php" => "<?php\n\nnamespace $namespace;\n\nfinal class Subject {}\n"],
        [new PestArch, new ClassesIn('Acme\Planted\Nests', must: new HaveFolderPrefix('Nest', below: 'Acme\Planted\Nests'))],
    );

    expect($results['Acme\Planted\Nests.haveFolderPrefix'])->toBe($isKept);
})->with([
    'folders that keep it' => ['NestOne/NestTwo', true],
    'one that does not' => ['NestOne/Two', false],
]);

it('fails when an exception names what is not there', function () {
    $results = PlantedProject::results(
        ['src/Excepted/Closed.php' => "<?php\n\nnamespace Acme\Planted\Excepted;\n\nfinal class Closed {}\n"],
        [new PestArch, new ClassesIn('Acme\Planted\Excepted', must: new BeFinal, except: new Except('Acme\Planted\Excepted\Gone', 'So.'))],
    );

    expect($results['it has no problems in the definition'])->toBeFalse();
});
