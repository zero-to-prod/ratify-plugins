<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\Except;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations\HasAttributes;
use Zerotoprod\Ratify\Expectations\HasMethods;
use Zerotoprod\Ratify\Expectations\HasNoConstructor;
use Zerotoprod\Ratify\Expectations\HasSuffix;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Expectations\IsInvokable;
use Zerotoprod\Ratify\Expectations\IsKind;
use Zerotoprod\Ratify\Expectations\IsReadonly;
use Zerotoprod\Ratify\Expectations\LacksAttributes;
use Zerotoprod\Ratify\Expectations\LacksSuffix;
use Zerotoprod\Ratify\Expectations\MayNotBeKind;
use Zerotoprod\Ratify\Expectations\MayNotExtend;
use Zerotoprod\Ratify\Expectations\MayNotImplement;
use Zerotoprod\Ratify\Expectations\MayNotUse;
use Zerotoprod\Ratify\Expectations\MayUse;
use Zerotoprod\Ratify\Expectations\MustExtend;
use Zerotoprod\Ratify\Expectations\MustImplement;
use Zerotoprod\Ratify\Expectations\NoPublicMethodsBesides;
use Zerotoprod\Ratify\Expectations\Returns;
use Zerotoprod\Ratify\Expectations\UsedOnlyBy;
use Zerotoprod\Ratify\Expectations\UsesTraits;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Shape;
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
        'Classes' => [new IsKind(Kind::Class_), $class('interface Subject {}'), $empty],
        'StringEnums' => [new IsKind(Kind::Enum, 'string'), $class('enum Subject { case one; }'), $class("enum Subject: string { case one = 'one'; }")],
        'Finals' => [new IsFinal, $class('class Subject {}'), $empty],
        'Readonlys' => [new IsReadonly, $empty, $class('final readonly class Subject {}')],
        'Children' => [new MustExtend("$support\\Base"), $empty, $class("final class Subject extends \\$support\\Base {}")],
        'Orphans' => [new MustExtend(null), $class("final class Subject extends \\$support\\Base {}"), $empty],
        'Signed' => [new MustImplement("$support\\Contract"), $empty, $class("final class Subject implements \\$support\\Contract {}")],
        'Traited' => [new UsesTraits("$support\\Helps"), $empty, $class("final class Subject { use \\$support\\Helps; }")],
        'Marked' => [new HasAttributes("$support\\Mark"), $empty, $class("#[\\$support\\Mark]\nfinal class Subject {}")],
        'Unmarked' => [new LacksAttributes("$support\\Mark"), $class("#[\\$support\\Mark]\nfinal class Subject {}"), $empty],
        'Suffixed' => [new HasSuffix('Thing'), $empty, $class('final class SubjectThing {}')],
        'Unsuffixed' => [new LacksSuffix('Old'), $class('final class SubjectOld {}'), $empty],
        'Invokables' => [new IsInvokable, $empty, $class('final class Subject { public function __invoke(): void {} }')],
        'Unbuilt' => [new HasNoConstructor, $class('final class Subject { public function __construct() {} }'), $empty],
        'Methods' => [new HasMethods('handle'), $empty, $class('final class Subject { public function handle(): void {} }')],
        'PublicMethods' => [
            new NoPublicMethodsBesides('__invoke'),
            $class('final class Subject { public function __invoke(): void {} public function other(): void {} }'),
            $class('final class Subject { public function __invoke(): void {} private function other(): void {} }'),
        ],
        'MayUse' => [new MayUse($support), $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $class("final class Subject { public ?\\$support\\Base \$one; }")],
        'NotFolder' => [new MayNotUse('Acme\Planted\Other'), $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $empty],
        'NotGlob' => [new MayNotUse('Acme\Planted\Other\Else*'), $class('final class Subject { public ?\Acme\Planted\Other\Elsewhere $one; }'), $empty],
        'NotVendor' => [new MayNotUse('Symfony\Component\Process'), $class('final class Subject { public ?\Symfony\Component\Process\Process $one; }'), $empty],
        'NotFunction' => [new MayNotUse('sleep'), $class('final class Subject { public function one(): void { sleep(1); } }'), $empty],
        'UsedByUsers' => [new UsedOnlyBy('Acme\Planted\Users'), $empty, $empty],
        'UsedByNone' => [new UsedOnlyBy, $empty, $empty],
        'IntEnums' => [new IsKind(Kind::Enum, 'int'), $class('enum Subject { case one; }'), $class('enum Subject: int { case one = 1; }')],
        'NoEnums' => [new MayNotBeKind(Kind::Enum), $class('enum Subject { case one; }'), $empty],
        'NoParents' => [new MayNotExtend("$support\\Base"), $class("final class Subject extends \\$support\\Base {}"), $empty],
        'NoContract' => [new MayNotImplement("$support\\Contract"), $class("final class Subject implements \\$support\\Contract {}"), $empty],
        'Returning' => [new Returns('string', of: 'handle'), $class('final class Subject { public function handle(): int { return 1; } }'), $class("final class Subject { public function handle(): string { return ''; } }")],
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

/** @return list<Shape> */
function plantedShapes(): array
{
    $shapes = [new Shape('Acme\Planted\Excepted', new IsFinal, except: new Except('Acme\Planted\Excepted\Open', 'So.'))];

    foreach (plantedExpectations() as $folder => [$Expectation]) {
        $shapes[] = new Shape("Acme\\Planted\\$folder", $Expectation);
    }

    return $shapes;
}

it('passes and fails each expectation', function (bool $isBroken) {
    $results = PlantedProject::results(plantedShapeProject($isBroken), [new PestArch, ...plantedShapes()]);
    $expected = ['it has no problems in the definition' => true, 'it loads every class' => true, 'Acme\Planted\Excepted.isFinal' => ! $isBroken];

    foreach (plantedExpectations() as $folder => [$Expectation]) {
        $expected["Acme\\Planted\\$folder.{$Expectation::name()}"] = ! $isBroken;
    }

    ksort($results);
    ksort($expected);

    expect($results)->toBe($expected);
})->with(['a project that keeps them' => false, 'a project that breaks them' => true]);

it('fails when an exception names what is not there', function () {
    $results = PlantedProject::results(
        ['src/Excepted/Closed.php' => "<?php\n\nnamespace Acme\Planted\Excepted;\n\nfinal class Closed {}\n"],
        [new PestArch, new Shape('Acme\Planted\Excepted', new IsFinal, except: new Except('Acme\Planted\Excepted\Gone', 'So.'))],
    );

    expect($results['it has no problems in the definition'])->toBeFalse();
});
