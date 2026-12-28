<?php

use Symfony\Component\Finder\Finder;
use Tests\PluginFolders;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Tool;

// Everything that a plugin needs is in its folder, and its folder needs nothing else. The package names no application.

/** Whether the text has a namespace of an application or of the tests, or finds a root by the depth of a folder. */
function namesAnApplication(string $text): bool
{
    return preg_match('/(?<![\w\\\\])\\\\?(?:App|Database|Tests)\\\\|dirname\(__DIR__/', $text) === 1;
}

it('names no application in what is installed', function () {
    $naming = [];

    foreach (Finder::create()->files()->in(dirname(__DIR__).'/src') as $File) {
        if (namesAnApplication($File->getContents())) {
            $naming[] = $File->getRelativePathname();
        }
    }

    expect($naming)->toBeEmpty("Take what these name as arguments:\n".implode("\n", $naming));
});

it('knows what names an application', function (string $text, bool $does) {
    expect(namesAnApplication($text))->toBe($does);
})->with([
    'an import' => ['use App\Models\User;', true],
    'from the root' => ['\App\Models\User::class', true],
    'in a text' => ["'App\\\\Models'", true],
    'a test' => ['use Tests\Project;', true],
    'the root by depth' => ['dirname(__DIR__, 4)', true],
    'another namespace that ends so' => ['use Acme\App\User;', false],
    'another word that ends so' => ['use WebApp\User;', false],
]);

/** @return class-string<Preset|Tool> what a definition registers, for which the folder is named */
function pluginClass(string $name): string
{
    $class = PluginFolders::classOf($name);

    return is_subclass_of($class, Preset::class) || is_subclass_of($class, Tool::class) ? $class : throw new RuntimeException("$class is not a plugin. Name the folder for the plugin that is in it.");
}

/**
 * The classes of this package that the code of a plugin names and may not. It may name its own, those of a tool, the class of another
 * plugin, the lists of calls, and what EveryArgument is given.
 *
 * @param  list<string>  $tools  the names of the folders that hold one
 * @return list<string>
 */
function foreignTo(string $plugin, string $code, array $tools): array
{
    preg_match_all('/(?<![\w\\\\])\\\\?(Zerotoprod\\\\{1,2}RatifyPlugins(?:\\\\{1,2}\w+)+)/', (string) preg_replace('/^namespace .*;$/m', '', $code), $matches);
    // A tool does not know of another, or of a plugin.
    $isTool = in_array($plugin, $tools, true);
    $folders = implode('|', array_map(fn (string $folder): string => preg_quote($folder, '/'), $isTool ? [$plugin] : [$plugin, ...$tools]));
    $shared = $isTool ? '' : '|(?:Laravel\\\\)?Calls$|EveryArgument\\\\\w+$|(?:Laravel\\\\)?(\w+)\\\\\1$';
    $names = array_unique(array_map(fn (string $name): string => str_replace('\\\\', '\\', $name), $matches[1]));

    return array_values(array_filter(
        $names,
        fn (string $name): bool => preg_match("/^Zerotoprod\\\\RatifyPlugins\\\\(?:(?:$folders)(?:\\\\|$)$shared)/", $name) !== 1,
    ));
}

/** @return list<string> */
function toolFolders(): array
{
    return array_values(array_filter(array_keys(PluginFolders::all()), fn (string $name): bool => is_subclass_of(pluginClass($name), Tool::class)));
}

it('has a plugin of its name in every folder', function (string $name) {
    expect(new ReflectionClass(pluginClass($name))->isFinal())->toBeTrue();
})->with(fn (): array => array_keys(PluginFolders::all()));

it('names nothing in a folder but the core, its tool and the plugins that it brings', function (string $name) {
    $names = [];

    foreach (Finder::create()->files()->name('*.php')->in(PluginFolders::all()[$name]) as $File) {
        array_push($names, ...foreignTo($name, $File->getContents(), toolFolders()));
    }

    expect($names)->toBeEmpty('Take these as arguments, or move them into the folder.');
})->with(fn (): array => array_keys(PluginFolders::all()));

it('knows what a folder may name', function (string $plugin, string $name, bool $isForeign) {
    expect(foreignTo($plugin, "<?php\n\nuse $name;\n", ['PhpStan', 'Rector']))->toBe($isForeign ? [$name] : []);
})->with([
    'its own' => ['Reveal', 'Zerotoprod\RatifyPlugins\Reveal\RevealRule', false],
    'the core' => ['Reveal', 'Zerotoprod\Ratify\Preset', false],
    'what a tool reads' => ['Reveal', 'Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule', false],
    'a plugin that it brings' => ['Strict', 'Zerotoprod\RatifyPlugins\Reveal\Reveal', false],
    'what is in the folder of another' => ['Strict', 'Zerotoprod\RatifyPlugins\Reveal\RevealRule', true],
    'what only begins like its own' => ['Reveal', 'Zerotoprod\RatifyPlugins\RevealAll\RevealAllRule', true],
    'a plugin of Laravel' => ['Strict', 'Zerotoprod\RatifyPlugins\Laravel\Routes\Routes', false],
    'what is in the folder of one' => ['Strict', 'Zerotoprod\RatifyPlugins\Laravel\Routes\RoutesRule', true],
    'the calls of Laravel' => ['Strict', 'Zerotoprod\RatifyPlugins\Laravel\Calls', false],
    'what an argument must be' => ['Strict', 'Zerotoprod\RatifyPlugins\EveryArgument\BeFrom', false],
    'a plugin, from a tool' => ['Rector', 'Zerotoprod\RatifyPlugins\Reveal\Reveal', true],
    'another tool, from a tool' => ['PhpStan', 'Zerotoprod\RatifyPlugins\Rector\RectorRule', true],
]);

it('finds a name that is written in a text', function () {
    expect(foreignTo('Reveal', "\$a = 'Zerotoprod\\\\RatifyPlugins\\\\Storage\\\\Store';", ['PhpStan']))->toBe(['Zerotoprod\RatifyPlugins\Storage\Store']);
});
