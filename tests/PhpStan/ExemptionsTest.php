<?php

use Symfony\Component\Process\Process;
use Tests\PhpStan\Fixtures\TextFixRule;
use Tests\Project;
use Zerotoprod\Ratify\Exclusion;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Selectors\HavingAttribute;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCallRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

// An exemption or except: that changes nothing is reported, as PHPStan reports an ignore that matches nothing. The tests that run PHPStan
// use a project of a few files, and the others check the configuration that a definition gives PHPStan.

/**
 * Writes the files of a project in a folder of its own, and returns the folder as PHPStan reports its paths.
 *
 * @param  array<string, string>  $files  the text of each file, by its path from the folder
 */
function exemptionsProject(array $files): string
{
    $root = sys_get_temp_dir().'/exemptions-'.bin2hex(random_bytes(8));

    foreach ($files as $path => $text) {
        @mkdir(dirname("$root/$path"), 0777, true);
        file_put_contents("$root/$path", $text);
    }

    @mkdir("$root/tmp");

    return (string) realpath($root);
}

/** Removes a project that exemptionsProject() wrote. */
function exemptionsRemove(string $root): void
{
    new Process(['rm', '-rf', $root])->run();
}

/**
 * Runs PHPStan over the project, with the configuration that the definition gives it.
 *
 * @param  list<string>  $options  what `analyse` takes, beside the configuration
 *
 * @throws RuntimeException when PHPStan does not finish
 */
function analyseExemptions(Ratify $Ratify, string $root, array $options): Process
{
    $file = $Ratify->tool(PhpStan::class)->file($Ratify);

    // JSON is valid neon.
    file_put_contents("$root/phpstan.neon", json_encode([
        'includes' => [$file],
        'parameters' => ['tmpDir' => "$root/tmp", 'parallel' => ['maximumNumberOfProcesses' => 1]],
    ], JSON_THROW_ON_ERROR));

    try {
        $Process = new Process(
            [PHP_BINARY, Project::root().'/vendor/bin/phpstan', 'analyse', ...$options, '-c', "$root/phpstan.neon", '--no-progress', '--memory-limit=1G'],
            Project::root(),
            ['PAO_DISABLE' => '1'],
            timeout: 120,
        );
        $Process->run();
    } finally {
        unlink($file);
    }

    // PHPStan ends with 1 when it reports errors, and with more when it fails.
    if ($Process->getExitCode() > 1 || str_contains($Process->getOutput().$Process->getErrorOutput(), 'Result is incomplete')) {
        throw new RuntimeException("PHPStan failed.\n{$Process->getOutput()}\n{$Process->getErrorOutput()}");
    }

    return $Process;
}

/**
 * Each error of the raw output as `<identifier> <path>:<line> <message>`, or as `<identifier> - <message>` for one that is not in a file of the project, such as an ignore that matched nothing.
 *
 * @return list<string>
 */
function exemptionsErrors(Process $Process, string $root): array
{
    $errors = [];

    foreach (array_filter(explode("\n", $Process->getOutput())) as $line) {
        if (preg_match('/^(.+?):(\d+):(.*?)(?: \[identifier=(\S+)\])?$/', $line, $matches) !== 1) {
            $errors[] = $line;

            continue;
        }

        $where = str_starts_with($matches[1], "$root/") ? substr($matches[1], strlen($root) + 1).":$matches[2]" : '-';
        $errors[] = trim(($matches[4] ?? '')." $where $matches[3]");
    }

    sort($errors);

    return $errors;
}

/** @param  list<Preset|Exempt>  $define */
function exemptionsDefinition(array $define): Ratify
{
    return new Ratify(Project::root().'/tests/Project', [new PhpStan(['app'], 9), ...$define], ['Acme\Fixture' => 'app']);
}

it('reports an exemption or except that changes nothing, and nothing that is used', function () {
    $root = exemptionsProject([
        'src/Exempt/Bad.php' => '<?php namespace Acme\Exempt; final class Bad { public function b(): int { return strlen("x"); } }',
        'src/Except/Bad.php' => '<?php namespace Acme\Except; final class Bad { public function b(): int { return strlen("x"); } }',
        'src/Clean/Fine.php' => '<?php namespace Acme\Clean; final class Fine { public function a(): int { return 1; } }',
        'src/Stale/Fine.php' => '<?php namespace Acme\Stale; final class Fine { public function a(): int { return 1; } }',
        'src/Dirty/Bad.php' => '<?php namespace Acme\Dirty; final class Bad { public function b(): int { return strlen("x"); } }',
    ]);

    try {
        $Process = analyseExemptions(new Ratify($root, [
            new PhpStan(['src'], 0),
            new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', except: ['Acme\Except', 'Acme\Clean']),
            new Exempt('src/Exempt', from: ForbiddenCallRule::class.':strlen', because: 'Used.'),
            new Exempt('src/Clean', from: ForbiddenCallRule::class.':strlen', because: 'Optional and unused.', mayChangeNothing: true),
            new Exempt('src/Stale', from: ForbiddenCallRule::class.':strlen', because: 'Unused, and strict.'),
        ], ['Acme' => 'src']), $root, ['-v', '--error-format=raw']);

        expect(exemptionsErrors($Process, $root))->toBe([
            'app.strlen src/Dirty/Bad.php:1 strlen() is not called here. No.',
            'ignore.unmatched - Ignored error pattern app.exempt.strlen.Acme.Clean was not matched in reported errors.',
            'ignore.unmatched - Ignored error pattern app.exempt.strlen.src.Stale was not matched in reported errors.',
        ]);
    } finally {
        exemptionsRemove($root);
    }
});

it('reports an except path that is not there, and does not stop the run', function () {
    $root = exemptionsProject([
        'src/Dirty/Bad.php' => '<?php namespace Acme\\Dirty; final class Bad { public function b(): int { return strlen("x"); } }',
        'src/Clean/Fine.php' => '<?php namespace Acme\\Clean; final class Fine { public function a(): int { return 1; } }',
    ]);

    try {
        $Process = analyseExemptions(new Ratify($root, [
            new PhpStan(['src'], 0),
            new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', except: ['src/Gone']),
        ], ['Acme' => 'src']), $root, ['-v', '--error-format=raw']);

        expect(exemptionsErrors($Process, $root))->toBe([
            'app.strlen src/Dirty/Bad.php:1 strlen() is not called here. No.',
            'ignore.unmatched - Ignored error pattern app.exempt.strlen.src.Gone was not matched in reported errors.',
        ]);
    } finally {
        exemptionsRemove($root);
    }
});

it('applies no fix to what an exemption accounts for', function () {
    $root = exemptionsProject([
        'src/Exempt/Fix.php' => "<?php\n\nreturn ['a'];\n",
        'src/Dirty/Fix.php' => "<?php\n\nreturn ['a'];\n",
    ]);

    try {
        analyseExemptions(new Ratify($root, [
            new PhpStan(['src'], 0),
            new PhpStanRule(TextFixRule::class, name: 'textFix'),
            new Exempt('src/Exempt', from: TextFixRule::class.':textFix', because: 'Used.'),
        ], ['Acme' => 'src']), $root, ['--fix']);

        // The file that is not exempt is fixed, so that the fix did run.
        expect(file_get_contents("$root/src/Exempt/Fix.php"))->toBe("<?php\n\nreturn ['a'];\n")
            ->and(file_get_contents("$root/src/Dirty/Fix.php"))->toBe("<?php\n\nreturn [3];\n");
    } finally {
        exemptionsRemove($root);
    }
});

it('tags what a rule accounts for by its place, with a dot for each character that is not a letter or digit', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', except: ['Acme\Fixture\Helpers']),
        new Exempt('Acme\Fixture\Helpers\Money', from: ForbiddenCallRule::class.':strlen', because: 'A test.'),
        new Exempt('app/Casts/CredentialCast.php', from: ForbiddenCallRule::class.':strlen', because: 'A test.'),
        new Exempt('app/Helpers', from: ForbiddenCallRule::class.':strlen', because: 'A test.'),
    ]);

    // The most specific place first: a file, then the class that is in the folder, then the excepted namespace, then the folder.
    expect($Ratify->tool(PhpStan::class)->config($Ratify))->toHaveKey('parameters.ignoreErrors', [
        ['identifier' => 'app.exempt.strlen.app.Casts.CredentialCast.php'],
        ['identifier' => 'app.exempt.strlen.Acme.Fixture.Helpers.Money'],
        ['identifier' => 'app.exempt.strlen.Acme.Fixture.Helpers'],
        ['identifier' => 'app.exempt.strlen.app.Helpers'],
    ]);
});

it('tags an exemption of the whole project as root, which is a place of every file', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen'),
        new Exempt('/', from: ForbiddenCallRule::class.':strlen', because: 'A test.', mayChangeNothing: true),
    ]);

    expect($Ratify->tool(PhpStan::class)->config($Ratify))
        ->toHaveKey('parameters.ignoreErrors', [['identifier' => 'app.exempt.strlen.root', 'reportUnmatched' => false]])
        ->toHaveKey('services.rule0.arguments.accounted', [['/', 'exempt.strlen.root']]);
});

it('suppresses what the whole project has, for an exemption of the project as a whole', function () {
    $root = exemptionsProject([
        'src/Dirty/Bad.php' => '<?php namespace Acme\Dirty; final class Bad { public function b(): int { return strlen("x"); } }',
    ]);

    try {
        $Process = analyseExemptions(new Ratify($root, [
            new PhpStan(['src'], 0),
            new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen'),
            new Exempt('/', from: ForbiddenCallRule::class.':strlen', because: 'A test.'),
        ], ['Acme' => 'src']), $root, ['-v', '--error-format=raw']);

        expect(exemptionsErrors($Process, $root))->toBeEmpty();
    } finally {
        exemptionsRemove($root);
    }
});

it('moves the except of a rule to what it accounts for, and reports one that changes nothing', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', except: ['Acme\Fixture\Helpers']),
        new Exempt('app/Models', from: ForbiddenCallRule::class.':strlen', because: 'A test.', mayChangeNothing: true),
    ]);

    expect($Ratify->tool(PhpStan::class)->config($Ratify))
        ->toHaveKey('services.rule0.arguments.except', [])
        ->toHaveKey('services.rule0.arguments.accounted', [
            ['Acme\Fixture\Helpers', 'exempt.strlen.Acme.Fixture.Helpers'],
            ['app/Models', 'exempt.strlen.app.Models'],
        ])
        ->toHaveKey('parameters.ignoreErrors', [
            ['identifier' => 'app.exempt.strlen.Acme.Fixture.Helpers'],
            ['identifier' => 'app.exempt.strlen.app.Models', 'reportUnmatched' => false],
        ]);
});

it('refuses two different places that have one tag, as the tag would be on both', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', identifier: 'same', except: ['Acme\Fixture\Helpers']),
        new ForbiddenCall(['trim'], instead: 'No.', name: 'trim', identifier: 'same', except: ['Acme\Fixture_Helpers']),
    ]);

    $Ratify->tool(PhpStan::class)->config($Ratify);
})->throws(
    InvalidArgumentException::class,
    ForbiddenCallRule::class.':strlen accounts for Acme\Fixture\Helpers and '.ForbiddenCallRule::class.':trim accounts for Acme\Fixture_Helpers, which are both tagged exempt.same.Acme.Fixture.Helpers.',
);

it('shares one ignore between two rules that share an identifier and a place, which is strict if either is', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', identifier: 'same'),
        new ForbiddenCall(['trim'], instead: 'No.', name: 'trim', identifier: 'same'),
        new Exempt('app/Models', from: ForbiddenCallRule::class.':strlen', because: 'A test.', mayChangeNothing: true),
        new Exempt('app/Models', from: ForbiddenCallRule::class.':trim', because: 'A test.'),
    ]);

    expect($Ratify->tool(PhpStan::class)->config($Ratify))
        ->toHaveKey('parameters.ignoreErrors', [['identifier' => 'app.exempt.same.app.Models']])
        ->toHaveKey('services.rule0.arguments.accounted', [['app/Models', 'exempt.same.app.Models']])
        ->toHaveKey('services.rule1.arguments.accounted', [['app/Models', 'exempt.same.app.Models']]);
});

it('keeps the except of a rule as it was, with no accounted places and no ignores, when the exemptions are off', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', except: ['Acme\Fixture\Helpers']),
        new Exempt('app/Models', from: ForbiddenCallRule::class.':strlen', because: 'A test.'),
    ]);

    expect($Ratify->tool(PhpStan::class)->config($Ratify, exemptions: false))
        ->toHaveKey('parameters.ignoreErrors', [])
        ->toHaveKey('services.rule0.arguments.except', ['Acme\Fixture\Helpers'])
        ->not->toHaveKey('services.rule0.arguments.accounted');
});

it('writes the file again when it is not what its name says, and keeps one that is', function () {
    // A path of its own, so that the file is not one that another test wrote.
    $Ratify = new Ratify(Project::root().'/tests/Project', [new PhpStan(['app/'.bin2hex(random_bytes(8))], 9)], ['Acme\Fixture' => 'app']);
    $PhpStan = $Ratify->tool(PhpStan::class);
    $file = $PhpStan->file($Ratify);

    try {
        $json = (string) file_get_contents($file);
        file_put_contents($file, '{}');

        expect($PhpStan->file($Ratify))->toBe($file)
            ->and(file_get_contents($file))->toBe($json);

        // A file that is what its name says is not written again, so its time of change stays.
        touch($file, 1_000_000_000);
        clearstatcache();

        expect($PhpStan->file($Ratify))->toBe($file)
            ->and(filemtime($file))->toBe(1_000_000_000);
    } finally {
        unlink($file);
    }
});

it('accounts for each class that has the attribute of an except selector, and reports one that has it and is not about, or a selector that selects nothing', function () {
    $root = exemptionsProject([
        'src/Home/Marker.php' => '<?php namespace Acme\Home; #[\Attribute] final class Marker {}',
        'src/Home/Uses.php' => '<?php namespace Acme\Home; #[Marker] final class Uses { public function b(): int { return strlen("x"); } }',
        'src/Home/Stale.php' => '<?php namespace Acme\Home; #[Marker] final class Stale { public function a(): int { return 1; } }',
        'src/Other/Bad.php' => '<?php namespace Acme\Other; final class Bad { public function b(): int { return strlen("x"); } }',
    ]);

    try {
        $Process = analyseExemptions(new Ratify($root, [
            new PhpStan(['src'], 0),
            new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', except: [new HavingAttribute('Acme\Home\Marker'), new HavingAttribute('Acme\Nothing')]),
        ], ['Acme' => 'src']), $root, ['-v', '--error-format=raw']);

        expect(exemptionsErrors($Process, $root))->toBe([
            'app.strlen src/Other/Bad.php:1 strlen() is not called here. No.',
            'ignore.unmatched - Ignored error pattern app.exempt.strlen.Acme.Home.Stale was not matched in reported errors.',
            'ignore.unmatched - Ignored error pattern app.exempt.strlen.attribute.Acme.Nothing was not matched in reported errors.',
        ]);
    } finally {
        exemptionsRemove($root);
    }
});

it('places an except selector by the classes that have its attribute, and by its text when it selects none', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', except: ['Acme\Fixture\Helpers', new HavingAttribute('Acme\Nothing')]),
    ]);

    expect($Ratify->tool(PhpStan::class)->config($Ratify, false))
        ->toHaveKey('services.rule0.arguments.except', ['Acme\Fixture\Helpers', 'attribute:Acme\Nothing'])
        ->and($Ratify->tool(PhpStan::class)->config($Ratify))->toHaveKey('services.rule0.arguments.accounted', [
            ['attribute:Acme\Nothing', 'exempt.strlen.attribute.Acme.Nothing'],
            ['Acme\Fixture\Helpers', 'exempt.strlen.Acme.Fixture.Helpers'],
        ]);
});

// Owners are left out of a rule as an except is, but they are not exemptions: nothing is accounted for, nothing is ignored, and one that changes nothing is not reported.

it('leaves out an owner as an except is, and accounts for none', function () {
    $Ratify = exemptionsDefinition([
        new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', owners: ['Acme\Fixture\Helpers']),
    ]);

    expect($Ratify->tool(PhpStan::class)->config($Ratify))
        ->toHaveKey('services.rule0.arguments.except', [])
        ->toHaveKey('services.rule0.arguments.owners', ['Acme\Fixture\Helpers'])
        ->toHaveKey('services.rule0.arguments.accounted', [])
        ->toHaveKey('parameters.ignoreErrors', []);
});

it('writes an owner as a plain list in the definition, and not as an exclusion', function () {
    /** @var PhpStanRule $Rule */
    $Rule = new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', owners: ['Acme\Owner'])->define()[0];
    $definition = $Rule->jsonSerialize();

    expect($definition['owners'])->toBe(['Acme\Owner'])
        ->and($definition['except'])->toBeInstanceOf(Exclusion::class);
});

it('writes no owners in the definition when there are none, so that it reads as it did', function () {
    /** @var PhpStanRule $Rule */
    $Rule = new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen')->define()[0];
    $definition = $Rule->jsonSerialize();

    expect($definition)->not->toHaveKey('owners');
});

it('reports nothing in an owner, and an owner that changes nothing is not reported', function () {
    $root = exemptionsProject([
        'src/Owner/Bad.php' => '<?php namespace Acme\Owner; final class Bad { public function b(): int { return strlen("x"); } }',
        'src/Stale/Fine.php' => '<?php namespace Acme\Stale; final class Fine { public function a(): int { return 1; } }',
        'src/Dirty/Bad.php' => '<?php namespace Acme\Dirty; final class Bad { public function b(): int { return strlen("x"); } }',
    ]);

    try {
        $Process = analyseExemptions(new Ratify($root, [
            new PhpStan(['src'], 0),
            new ForbiddenCall(['strlen'], instead: 'No.', name: 'strlen', owners: ['Acme\Owner', 'Acme\Stale']),
        ], ['Acme' => 'src']), $root, ['-v', '--error-format=raw']);

        expect(exemptionsErrors($Process, $root))->toBe([
            'app.strlen src/Dirty/Bad.php:1 strlen() is not called here. No.',
        ]);
    } finally {
        exemptionsRemove($root);
    }
});
