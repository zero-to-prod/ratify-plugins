<?php

use Symfony\Component\Process\Process;
use Tests\Project;

// Every tool is only suggested, so a definition has to load without the ones that it does not register.

/** What each process begins with: classes are loaded as Composer would, but for those that are missing, and the functions of no package are there. */
const withoutMissing = <<<'PHP'
    [, $root, $missing] = $argv;
    require "$root/vendor/composer/ClassLoader.php";
    $ClassLoader = new Composer\Autoload\ClassLoader("$root/vendor");
    foreach (require "$root/vendor/composer/autoload_psr4.php" as $prefix => $paths) {
        $ClassLoader->setPsr4($prefix, $paths);
    }
    $ClassLoader->addClassMap(require "$root/vendor/composer/autoload_classmap.php");
    $ClassLoader->register();
    spl_autoload_register(function (string $class) use ($missing): void {
        foreach (explode(',', $missing) as $prefix) {
            str_starts_with($class, $prefix) && throw new LogicException("It loads $class, which is not installed.");
        }
    }, prepend: true);
    PHP;

/**
 * @param  list<string>  $missing  the namespaces of what is not installed
 * @param  string  $definition  code that gives the Ratify
 */
function loadsWithout(array $missing, string $definition): string
{
    $code = withoutMissing."\n\$Ratify = $definition;\njson_encode(\$Ratify, JSON_THROW_ON_ERROR);\necho 'loaded';";
    $Process = new Process([PHP_BINARY, '-r', $code, '--', Project::root(), implode(',', $missing)], timeout: 60);
    $Process->run();

    return $Process->getOutput().$Process->getErrorOutput();
}

/** A definition of the project of the fixtures with these plugins, which are given as code below their namespace. */
function definitionOf(string ...$plugins): string
{
    $registered = implode(', ', array_map(fn (string $plugin): string => "new Zerotoprod\\RatifyPlugins\\$plugin", $plugins));

    return "new Zerotoprod\\Ratify\\Ratify(\"\$root/tests/Project\", [$registered], ['Acme\\\\Fixture' => 'app'])";
}

it('loads without a tool that it does not register', function (array $missing, string $definition) {
    /** @var list<string> $missing */
    expect(loadsWithout($missing, $definition))->toBe('loaded');
})->with([
    'PHPStan' => [['PHPStan\\', 'Larastan\\'], definitionOf('PestArch\PestArch', "Rector\Rector(['app'])", "Pint\Pint('laravel')", "Rector\RectorRule('Rector\\Removing\\Rector\\FuncCall\\RemoveFuncCallRector', ['dd'])")],
    'Rector' => [['Rector\\'], definitionOf('PestArch\PestArch', "PhpStan\PhpStan(9, ['app'])", "Pint\Pint('laravel')", "PestArch\ForbiddenText('configInViews', ['resources/views'], '/x/', 'No.')")],
    'Pest' => [['Pest\\', 'PHPUnit\\'], definitionOf("PhpStan\PhpStan(9, ['app'])", "Rector\Rector(['app'])", "Pint\Pint('laravel')", "ForbiddenCode\ForbiddenCode('todo', message: 'No.', comments: '/TODO/')")],
    'Pint' => [['Laravel\\Pint\\', 'PhpCsFixer\\'], definitionOf('PestArch\PestArch', "PhpStan\PhpStan(9, ['app'])", "Rector\Rector(['app'])")],
    // It registers a plugin of each kind, and names many of the classes of these.
    'Laravel' => [['Illuminate\\', 'Laravel\\', 'Orchestra\\'], 'require "$root/tests/Project/ratify.php"'],
    'Inertia' => [['Inertia\\'], 'require "$root/tests/Project/ratify.php"'],
    'the DataModel packages' => [['Zerotoprod\\DataModel\\', 'ZeroToProd\\DbModel\\'], 'require "$root/tests/Project/ratify.php"'],
]);

it('sees that something missing is loaded', function () {
    expect(loadsWithout(['Pest\\'], definitionOf('PestArch\PestArch').'->tool(Pest\Arch\Support\Composer::userNamespaces()[0])'))->toContain('It loads Pest\Arch\Support\Composer');
});
