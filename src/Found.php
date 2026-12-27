<?php

namespace Zerotoprod\RatifyPlugins;

use Zerotoprod\Ratify\Ratify;

/**
 * Where a namespace, class or path of a definition is, from the root.
 *
 * @internal
 */
final readonly class Found
{
    /** @return list<string> the folders and files. None when it is not there */
    public static function paths(Ratify $Ratify, string $name): array
    {
        $pattern = (string) preg_replace('/<\w+>/', '*', trim($name, '\\'));
        $namespaces = array_filter(
            array_keys($Ratify->Source->roots),
            fn (string $namespace): bool => $pattern === $namespace || str_starts_with($pattern, "$namespace\\"),
        );
        usort($namespaces, fn (string $one, string $other): int => strlen($other) <=> strlen($one));
        $namespace = $namespaces[0] ?? null;

        if ($namespace === null) {
            return self::relative($Ratify, glob("$Ratify->root/$pattern") ?: []);
        }

        $path = rtrim("$Ratify->root/".$Ratify->Source->roots[$namespace].str_replace('\\', '/', substr($pattern, strlen($namespace))), '/');

        // A class may have the name of a folder.
        return self::relative($Ratify, [...glob($path, GLOB_ONLYDIR) ?: [], ...glob("$path.php") ?: []]);
    }

    /** @return list<string> those of what is planted */
    public static function planted(Ratify $Ratify): array
    {
        return array_merge([], ...array_map(fn (string $name): array => self::paths($Ratify, $name), $Ratify->skipping));
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function relative(Ratify $Ratify, array $paths): array
    {
        return array_map(fn (string $path): string => substr($path, strlen("$Ratify->root/")), $paths);
    }
}
