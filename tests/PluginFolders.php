<?php

namespace Tests;

use Rector\Contract\Rector\RectorInterface;
use ReflectionClass;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/** The plugins, for the tests that hold every plugin to something. */
final readonly class PluginFolders
{
    /** @return array<string, string> the folder of each plugin, by its name. Those of Laravel are a folder below */
    public static function all(): array
    {
        $src = dirname(__DIR__).'/src';
        $folders = array_filter(
            [...glob("$src/*", GLOB_ONLYDIR) ?: [], ...glob("$src/Laravel/*", GLOB_ONLYDIR) ?: []],
            fn (string $folder): bool => basename($folder) !== 'Laravel',
        );

        return array_combine(array_map(fn (string $folder): string => str_replace('/', '\\', substr($folder, strlen($src) + 1)), $folders), $folders);
    }

    /** @return list<class-string> what a definition registers of each, for which its folder is named */
    public static function classes(): array
    {
        /** @var list<class-string> */
        return array_map(self::classOf(...), array_keys(self::all()));
    }

    public static function classOf(string $name): string
    {
        $parts = explode('\\', $name);

        return "Zerotoprod\\RatifyPlugins\\$name\\".end($parts);
    }

    /**
     * What is planted, for a plugin or for recipes, by the name of the folder of the tests.
     *
     * @return array<string, string>
     */
    public static function planted(): array
    {
        $folders = array_map(dirname(...), glob(__DIR__.'/*/Foreign/plugin.php') ?: []);

        return array_combine(array_map(fn (string $folder): string => basename(dirname($folder)), $folders), $folders);
    }

    /**
     * The rules that are in the folder of a plugin. PhpStanRule and its like only register one.
     *
     * @return array<class-string, string> the name of the plugin, by the class of the rule
     */
    public static function rules(): array
    {
        $rules = [];

        foreach (self::all() as $plugin => $folder) {
            // A file that begins in lower case declares no class.
            foreach (glob("$folder/[A-Z]*.php") ?: [] as $file) {
                $class = "Zerotoprod\\RatifyPlugins\\$plugin\\".basename($file, '.php');

                if ((is_subclass_of($class, FileCheck::class) || is_subclass_of($class, NodeCheck::class) || is_subclass_of($class, RectorInterface::class)) && ! new ReflectionClass($class)->isAbstract()) {
                    $rules[$class] = basename(str_replace('\\', '/', $plugin));
                }
            }
        }

        return $rules;
    }
}
