<?php

use Tests\Project\Recipes;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Rector\Rector;

/*
 * The project that the fixtures of the rules are written for, with every recipe. It takes nothing from the project that the plugins are
 * in. tests/PhpStan/Foreign/ is another, which shows that the rules work on other names.
 */
return new Ratify(
    root: __DIR__,
    define: [
        new PestArch,
        // Only our rules, and what stops them.
        new PhpStan(paths: ['app', 'routes'], level: 0),
        // What checks the parameters that the recipe of raw input asks for. No test runs it here.
        new Rector(paths: ['app']),
        ...Recipes::all(),
    ],
    namespaces: ['Acme\Fixture' => 'app'],
);
