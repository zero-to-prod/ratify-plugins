<?php

namespace Tests;

use Rector\Contract\Rector\RectorInterface;
use ReflectionClass;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/** The plugins, for the tests that hold every plugin to something. */
final readonly class PluginFolders
{
    /** @return array<string, string> the folder of each plugin, by its name */
    public static function all(): array
    {
        $folders = glob(dirname(__DIR__).'/src/*', GLOB_ONLYDIR) ?: [];

        return array_combine(array_map(basename(...), $folders), $folders);
    }

    /** @return array<string, string> the folder of what is planted for each plugin that has one, by its name */
    public static function planted(): array
    {
        $names = array_keys(self::all());
        $folders = array_combine($names, array_map(fn (string $name): string => __DIR__."/$name/Foreign", $names));

        return array_filter($folders, fn (string $folder): bool => is_file("$folder/plugin.php"));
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
                    $rules[$class] = $plugin;
                }
            }
        }

        return $rules;
    }
}
