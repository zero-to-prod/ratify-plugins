<?php

use Pest\Rector\Set\PestSetList;
use Tests\Layer;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Kind as OfKind;
use Zerotoprod\RatifyPlugins\NoDebuggingCalls\NoDebuggingCalls;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Pint\Pint;
use Zerotoprod\RatifyPlugins\Pint\PintRule;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\Rector\RectorSet;

/* The architecture of this package, checked by its own plugins. What a folder may name is in tests/BoundaryTest.php. */
return new Architecture(
    root: __DIR__,
    layers: Layer::class,
    namespace: 'Zerotoprod\RatifyPlugins',
    path: 'src',
    shapes: [
        'Zerotoprod\RatifyPlugins' => ['coversBelow' => false],
        'Zerotoprod\RatifyPlugins\<Plugin>' => ['coversBelow' => false],
    ],
    rules: [
        new Rule('finalClasses', new AllOf(new In(Layer::app), new OfKind(Kind::Class_)), [new IsFinal], 'A plugin is configured, and not extended.'),
    ],
    planted: [
        'tests/*/Fixtures',
        'tests/*/Foreign',
        'tests/*/Source',
        'tests/Project/app',
    ],
    plugins: [
        new PestArch,
        new PhpStan(level: 9, paths: ['src', 'tests', 'architecture.php']),
        new Rector(paths: ['src', 'tests']),
        new Pint(preset: 'laravel'),
        new PintRule('method_argument_space', ['on_multiline' => 'ensure_fully_multiline', 'attribute_placement' => 'same_line']),
        new NoDebuggingCalls,
        new RectorSet(PestSetList::CODING_STYLE),
    ],
);
