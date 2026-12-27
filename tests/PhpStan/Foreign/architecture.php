<?php

use Acme\Shop\Support\Record;
use Zerotoprod\RatifyPlugins\PhpStan\ClassRole;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\Ratify\Architecture;

/*
 * A project that shares nothing with the one that has the plugins but Laravel. Every plugin is as it sets it up, in the `Foreign/plugin.php` of its folder, which
 * returns one or a list. ForeignProjectTest runs PHPStan with it.
 */
$plugins = array_map(fn (string $file): mixed => require $file, glob(dirname(__DIR__, 2).'/*/Foreign/plugin.php') ?: []);

return new Architecture(
    root: __DIR__,
    layers: ForeignLayer::class,
    namespace: 'Acme\Shop',
    path: 'src',
    plugins: [
        // Only our rules, and what stops them.
        new PhpStan(level: 0, paths: ['src'], identifierPrefix: 'shop', absentLayers: ['rules', 'casts', 'sessionWrite', 'cacheRead']),
        // A base class here, and a trait in that project.
        new ClassRole('dataModel', [Record::class]),
        ...array_merge([], ...array_map(fn (mixed $given): array => is_array($given) ? $given : [$given], $plugins)),
    ],
);
