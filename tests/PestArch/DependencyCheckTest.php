<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations\BeUsedOnlyBy;
use Zerotoprod\Ratify\Expectations\NotUse;
use Zerotoprod\Ratify\Expectations\UseOnly;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Subject;
use Zerotoprod\RatifyPlugins\PestArch\Expectations;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

/** @return string|null why the check failed, or null when it passed */
function dependencyFailure(string $declaration, Expectation $Expectation, ?string $class = null): ?string
{
    $root = sys_get_temp_dir().'/ratify-dependency-'.bin2hex(random_bytes(8));
    mkdir("$root/src", 0777, true);
    file_put_contents("$root/src/Subject.php", "<?php\n\nnamespace Acme\\Temp;\n\n$declaration\n");

    try {
        $Ratify = new Ratify($root, [], ['Acme\Temp' => 'src']);
        $Expectations = new Expectations($Ratify);
        $Expectations->check($Expectation, [new Subject('src/Subject.php', $class ?? 'Acme\Temp\Subject')]);
    } catch (Throwable $Failure) {
        return $Failure->getMessage();
    } finally {
        @unlink("$root/src/Subject.php");
        @rmdir("$root/src");
        @rmdir($root);
    }

    return null;
}

it('filters uses for each dependency expectation like Pest does', function (string $declaration, Expectation $Expectation, bool $passes) {
    expect(dependencyFailure($declaration, $Expectation) === null)->toBe($passes);
})->with([
    'UseOnly ignores PHP functions' => [
        'final class Subject { public function run(): void { strlen("one"); } }',
        new UseOnly([]),
        true,
    ],
    'UseOnly ignores PHP classes' => [
        'final class Subject { public ?\DateTime $one = null; }',
        new UseOnly([]),
        true,
    ],
    'UseOnly ignores core expressions' => [
        'final class Subject { public function run(): void { $one = clone $this; isset($one); empty($one); print "one"; } }',
        new UseOnly([]),
        true,
    ],
    'UseOnly ignores PHP interfaces' => [
        'final class Subject { public ?\Countable $one = null; }',
        new UseOnly([]),
        true,
    ],
    'UseOnly fails for a user enum not named' => [
        'final class Subject { public ?\Zerotoprod\Ratify\Kind $one = null; }',
        new UseOnly([]),
        false,
    ],
    'UseOnly matches a user class without case' => [
        'final class Subject { public ?\Zerotoprod\RatifyPlugins\PestArch\Expectations $one = null; }',
        new UseOnly('\zerotoprod\ratifyplugins\pestarch\expectations'),
        true,
    ],
    'UseOnly fails for a user class not named' => [
        'final class Subject { public ?\Zerotoprod\RatifyPlugins\PestArch\PestArch $one = null; }',
        new UseOnly('Acme\Temp'),
        false,
    ],
    'NotUse sees a PHP function' => [
        'final class Subject { public function run(): void { sleep(1); } }',
        new NotUse('sleep'),
        false,
    ],
    'NotUse sees a PHP class' => [
        'final class Subject { public ?\DateTime $one = null; }',
        new NotUse('DateTime'),
        false,
    ],
    'NotUse sees a PHP class without case' => [
        'final class Subject { public ?\DateTimeImmutable $one = null; }',
        new NotUse('datetimeimmutable'),
        false,
    ],
    'NotUse sees a clone expression' => [
        'final class Subject { public function run(): void { clone $this; } }',
        new NotUse('clone'),
        false,
    ],
    'NotUse sees isset' => [
        'final class Subject { public function run(): void { isset($one); } }',
        new NotUse('isset'),
        false,
    ],
    'NotUse sees empty' => [
        'final class Subject { public function run(): void { empty($one); } }',
        new NotUse('empty'),
        false,
    ],
    'NotUse sees print' => [
        'final class Subject { public function run(): void { print "one"; } }',
        new NotUse('print'),
        false,
    ],
    'NotUse sees eval' => [
        'final class Subject { public function run(): void { eval("1;"); } }',
        new NotUse('eval'),
        false,
    ],
    'NotUse sees exit' => [
        'final class Subject { public function run(): void { exit; } }',
        new NotUse('exit'),
        false,
    ],
    'NotUse sees die' => [
        'final class Subject { public function run(): void { die; } }',
        new NotUse('die'),
        false,
    ],
    'NotUse does not see include' => [
        'final class Subject { public function run(): void { include "one.php"; } }',
        new NotUse('include'),
        true,
    ],
]);

it('reports the line and path of an offending use', function () {
    $declaration = "final class Subject\n{\n    public function run(): void\n    {\n        new \\DateTime();\n        new \\Zerotoprod\\RatifyPlugins\\PestArch\\PestArch();\n    }\n}";
    $useOnly = dependencyFailure($declaration, new UseOnly([]));
    $notUse = dependencyFailure($declaration, new NotUse('DateTime'));
    $usedBy = dependencyFailure($declaration, new BeUsedOnlyBy('Acme\Temp\Allowed'), 'DateTime');

    expect($useOnly)->toContain('Acme\Temp\Subject uses Zerotoprod\RatifyPlugins\PestArch\PestArch at src/Subject.php:10')
        ->and($notUse)->toContain('Acme\Temp\Subject uses DateTime at src/Subject.php:9')
        ->and($usedBy)->toContain('src/Subject.php:9');
});

it('checks that only the named users use a target', function (array $expectation, array $files, bool $passes) {
    $results = PlantedProject::results([
        'src/Pages/A.php' => "<?php\n\nnamespace Acme\\Planted\\Pages;\n\nclass A { public function make(): A { return new A; } }\n",
        ...$files,
    ], [new PestArch, new EveryClass(new In('Acme\Planted\Pages'), must: new BeUsedOnlyBy(...$expectation), because: 'So.', name: 'pages')]);

    expect($results['pages'])->toBe($passes);
})->with([
    'a class may use itself with nothing named' => [[], [], true],
    'a function in another namespace breaks it' => [
        [],
        ['src/Strays/helpers.php' => "<?php\n\nnamespace Acme\\Planted\\Strays;\n\nfunction usesA(): void { new \\Acme\\Planted\\Pages\\A(); }\n"],
        false,
    ],
    'a function in a named namespace is allowed' => [
        ['Acme\Planted\Strays'],
        ['src/Strays/helpers.php' => "<?php\n\nnamespace Acme\\Planted\\Strays;\n\nfunction usesA(): void { new \\Acme\\Planted\\Pages\\A(); }\n"],
        true,
    ],
    'a named class is allowed, and another is not' => [
        ['Acme\Planted\Users\Allowed'],
        [
            'src/Users/Allowed.php' => "<?php\n\nnamespace Acme\\Planted\\Users;\n\nclass Allowed { public ?\\Acme\\Planted\\Pages\\A \$a = null; }\n",
            'src/Users/Other.php' => "<?php\n\nnamespace Acme\\Planted\\Users;\n\nclass Other { public ?\\Acme\\Planted\\Pages\\A \$a = null; }\n",
        ],
        false,
    ],
    'a wildcard names the classes it matches' => [
        ['Acme\Planted\Users\*'],
        [
            'src/Users/Allowed.php' => "<?php\n\nnamespace Acme\\Planted\\Users;\n\nclass Allowed { public ?\\Acme\\Planted\\Pages\\A \$a = null; }\n",
        ],
        true,
    ],
]);

it('lets a class use itself and its folder when UseOnly names it', function (array $expectation, bool $passes) {
    $results = PlantedProject::results([
        'src/Pages/A.php' => "<?php\n\nnamespace Acme\\Planted\\Pages;\n\nclass A { public ?A \$a = null; }\n",
        'src/Pages/B.php' => "<?php\n\nnamespace Acme\\Planted\\Pages;\n\nclass B { public ?A \$a = null; }\n",
    ], [new PestArch, new EveryClass(new In('Acme\Planted\Pages'), must: new UseOnly(...$expectation), because: 'So.', name: 'pages')]);

    expect($results['pages'])->toBe($passes);
})->with([
    'nothing named' => [[], false],
    'another class named' => [['Acme\Planted\Pages\Other'], false],
    'the used class named' => [['Acme\Planted\Pages\A'], true],
    'its folder named' => [['Acme\Planted\Pages'], true],
]);

it('passes for no target, and reuses the filtered uses of a file', function () {
    $root = sys_get_temp_dir().'/ratify-dependency-'.bin2hex(random_bytes(8));
    mkdir("$root/src", 0777, true);
    file_put_contents("$root/src/Subject.php", "<?php\n\nnamespace Acme\\Temp;\n\nfinal class Subject { public ?\\DateTime \$one = null; }\n");

    try {
        $Ratify = new Ratify($root, [], ['Acme\Temp' => 'src']);
        $Expectations = new Expectations($Ratify);
        $Subject = new Subject('src/Subject.php', 'Acme\Temp\Subject');

        $Expectations->check(new BeUsedOnlyBy, [new Subject('src/Empty.php')]);

        foreach ([1, 2] as $time) {
            expect(fn () => $Expectations->check(new NotUse('DateTime'), [$Subject]))
                ->toThrow('Acme\Temp\Subject uses DateTime');
        }
    } finally {
        @unlink("$root/src/Subject.php");
        @rmdir("$root/src");
        @rmdir($root);
    }
});

it('ignores a symbol whose autoloader throws', function () {
    $root = sys_get_temp_dir().'/ratify-dependency-'.bin2hex(random_bytes(8));
    mkdir("$root/src", 0777, true);
    file_put_contents("$root/src/Subject.php", "<?php\n\nnamespace Acme\\Temp;\n\nfinal class Subject { public ?\\RatifyThrows\\Mystery \$one = null; }\n");
    spl_autoload_register($thrower = function (string $class): void {
        if (str_starts_with($class, 'RatifyThrows')) {
            throw new RuntimeException('Cannot load.');
        }
    });

    try {
        $Ratify = new Ratify($root, [], ['Acme\Temp' => 'src']);
        $Expectations = new Expectations($Ratify);

        $Expectations->check(new UseOnly([]), [new Subject('src/Subject.php', 'Acme\Temp\Subject')]);
    } finally {
        spl_autoload_unregister($thrower);
        @unlink("$root/src/Subject.php");
        @rmdir("$root/src");
        @rmdir($root);
    }
});

it('lets a class use itself under NotUse', function () {
    $failure = dependencyFailure(
        'final class Subject { public ?\Zerotoprod\RatifyPlugins\PestArch\PestArch $one = null; }',
        new NotUse('Zerotoprod\RatifyPlugins\PestArch\PestArch'),
        'Zerotoprod\RatifyPlugins\PestArch\PestArch',
    );

    expect($failure)->toBeNull();
});
