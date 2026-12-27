<?php

use Pest\Rector\Set\PestSetList;
use Tests\Layer;
use Zerotoprod\Ratify\Covers;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\RatifyPlugins\NoDebuggingCalls\NoDebuggingCalls;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Pint\Pint;
use Zerotoprod\RatifyPlugins\Pint\PintRule;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\Rector\RectorSet;

/* The architecture of this package, checked by its own plugins. What a folder may name is in tests/BoundaryTest.php. */
return new Ratify(
    root: __DIR__,
    define: [
        new Covers(['Zerotoprod\RatifyPlugins', 'Zerotoprod\RatifyPlugins\<Plugin>'], below: false),
        new Rule('finalClasses', new AllOf(new In(Layer::app), new OfKind(Kind::Class_)), new IsFinal, 'A plugin is configured, and not extended.'),
        new PestArch,
        new PhpStan(level: 9, paths: ['src', 'tests', 'ratify.php'], layers: Layer::class),
        new Rector(paths: ['src', 'tests']),
        new Pint(preset: 'laravel'),
        new PintRule('method_argument_space', ['on_multiline' => 'ensure_fully_multiline', 'attribute_placement' => 'same_line']),
        new NoDebuggingCalls,
        new RectorSet(PestSetList::CODING_STYLE),
    ],
    source: ['Zerotoprod\RatifyPlugins' => 'src'],
    planted: [
        'tests/*/Fixtures',
        'tests/*/Foreign',
        'tests/*/Source',
        'tests/Project/app',
    ],
);
