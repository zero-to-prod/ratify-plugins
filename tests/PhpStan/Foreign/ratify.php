<?php

use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\Ratify\Ratify;

/*
 * A project that shares nothing with the one that has the plugins but Laravel. Every plugin is as it sets it up, in the `Foreign/plugin.php` of its folder, which
 * returns one or a list. ForeignProjectTest runs PHPStan with it.
 */
$plugins = array_map(fn (string $file): mixed => require $file, glob(dirname(__DIR__, 2).'/*/Foreign/plugin.php') ?: []);

return new Ratify(
    root: __DIR__,
    define: [
        // Only our rules, and what stops them.
        new PhpStan(paths: ['src'], level: 0, identifierPrefix: 'shop'),
        ...array_merge([], ...array_map(fn (mixed $given): array => is_array($given) ? $given : [$given], $plugins)),
    ],
    namespaces: ['Acme\Shop' => 'src'],
);
