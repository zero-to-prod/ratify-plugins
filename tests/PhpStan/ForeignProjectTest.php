<?php

use Symfony\Component\Process\Process;
use Tests\PluginFolders;
use Tests\Project;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\Ratify\PluginSet;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

// Foreign/ is a project with other namespaces, folders and names. It shows that a rule works from its configuration alone.
// Its architecture.php takes each plugin from the `Foreign/plugin.php` of its folder, beside what is planted for it.

/** @return list<Plugin> each without options. One that cannot be without them has nothing to be on for */
function barePlugins(): array
{
    $plugins = [];

    foreach (array_keys(PluginFolders::planted()) as $name) {
        $class = "Zerotoprod\\RatifyPlugins\\$name\\$name";
        assert(is_subclass_of($class, Plugin::class));

        if ((new ReflectionClass($class)->getConstructor()?->getNumberOfRequiredParameters() ?? 0) === 0) {
            $plugins[] = new $class;
        }
    }

    return $plugins;
}

/** No layer, for a project that says nothing of itself. */
enum NoLayer: string {}

/** @param  list<Plugin>  $plugins */
function bareArchitecture(array $plugins): Architecture
{
    $asked = array_values(array_unique(array_merge([], ...array_map(fn (PhpStanRule $PhpStanRule): array => $PhpStanRule->layers(), new PluginSet([new PhpStan(0, []), ...$plugins])->read(PhpStanRule::class)))));

    return new Architecture(__DIR__.'/Foreign', NoLayer::class, 'Acme\Shop', 'src', plugins: [
        new PhpStan(level: 0, paths: ['src'], absentLayers: $asked), ...$plugins,
    ]);
}

/** @return list<string> each error as `file:line identifier` */
function analyzeForeign(Architecture $Architecture): array
{
    $foreign = $Architecture->root;
    // A cache of its own, as PHPStan's does not see a change in a class that the rules use, and other runs share it.
    $folder = sys_get_temp_dir().'/foreign-'.bin2hex(random_bytes(8));
    mkdir($folder);
    $planted = array_values(PluginFolders::planted());
    // JSON is valid neon.
    file_put_contents("$folder/phpstan.neon", json_encode([
        'includes' => [Project::root().'/vendor/larastan/larastan/extension.neon', $Architecture->plugin(PhpStan::class)->file($Architecture)],
        'parameters' => [
            'tmpDir' => $folder,
            'paths' => $planted,
            // PHPStan hashes every file that Composer can load, and Rector's tests write theirs to its fixtures and remove them again.
            'excludePaths' => ['analyseAndScan' => [
                dirname(__DIR__).'/*/Fixtures/*', ...array_map(fn (string $path): string => "$path/plugin.php", $planted),
            ]],
            'bootstrapFiles' => ["$foreign/bootstrap.php"],
            'parallel' => ['maximumNumberOfProcesses' => 1],
        ],
    ], JSON_THROW_ON_ERROR));

    try {
        // Without -v the raw format has identifiers only when PHPStan finds itself run by an AI agent.
        $Process = new Process(
            [PHP_BINARY, Project::root().'/vendor/bin/phpstan', 'analyse', '-v', '-c', "$folder/phpstan.neon", '--error-format=raw', '--no-progress', '--memory-limit=1G'],
            // Larastan has Testbench boot an application, which it does from a folder with a vendor folder.
            Project::root(),
            ['PAO_DISABLE' => '1'],
            timeout: 120,
        );
        $Process->run();
    } finally {
        new Process(['rm', '-rf', $folder])->run();
    }

    // PHPStan ends with 1 for errors in the code as well as for its own, which have no file.
    if ($Process->getExitCode() > 1 || preg_match('/^\?:|Result is incomplete/m', $Process->getOutput().$Process->getErrorOutput()) === 1) {
        throw new RuntimeException("PHPStan failed.\n{$Process->getOutput()}\n{$Process->getErrorOutput()}");
    }

    $lines = [];

    foreach (explode("\n", $Process->getOutput()) as $line) {
        if (preg_match('/^(.+?\.php:\d+):(.*?)(?: \[identifier=(\S+)\])?$/', $line, $matches) === 1) {
            $lines[] = str_replace(["$foreign/", ...array_map(fn (string $path): string => "$path/", $planted)], '', $matches[1]).' '.($matches[3] ?? $matches[2]);
        }
    }

    // An error in the configuration has no file either.
    if ($lines === [] && ! $Process->isSuccessful()) {
        throw new RuntimeException("PHPStan failed.\n{$Process->getOutput()}\n{$Process->getErrorOutput()}");
    }

    sort($lines);

    return $lines;
}

/** @return list<string> what the file of that name in the `Foreign/` of each plugin expects */
function expectedIn(string $name): array
{
    $lines = [];

    $ofPlugins = array_filter(array_map(fn (string $planted): string => "$planted/$name", array_values(PluginFolders::planted())), is_file(...));

    foreach ($ofPlugins as $file) {
        array_push($lines, ...file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []);
    }

    sort($lines);

    return $lines;
}

it('reports in another project what each expected.txt lists, and nothing else', function () {
    expect(analyzeForeign(Architecture::load(__DIR__.'/Foreign/architecture.php')))->toBe(expectedIn('expected.txt'));
});

it('reports only what each bare.txt lists when every rule is on and nothing is configured', function () {
    expect(analyzeForeign(bareArchitecture(barePlugins())))->toBe(expectedIn('bare.txt'));
});

it('reports nothing when no rule is on', function () {
    expect(analyzeForeign(bareArchitecture([])))->toBeEmpty();
});

it('plants a violation for each plugin with a PHPStan rule', function () {
    $without = array_filter(
        array_filter(PluginFolders::rules(), fn (string $class): bool => is_subclass_of($class, FileCheck::class) || is_subclass_of($class, NodeCheck::class), ARRAY_FILTER_USE_KEY),
        fn (string $plugin): bool => (@file_get_contents((PluginFolders::planted()[$plugin] ?? '').'/expected.txt') ?: '') === '',
    );

    expect(array_keys($without))->toBeEmpty('Plant a violation in the `Foreign/` of its plugin, and list it in `Foreign/expected.txt`.');
});
