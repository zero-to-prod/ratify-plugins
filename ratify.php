<?php

use Pest\Rector\Set\PestSetList;
use PhpParser\Node\Expr\Exit_;
use Rector\Removing\Rector\FuncCall\RemoveFuncCallRector;
use Tests\Layer;
use Zerotoprod\Ratify\CodeLivesIn;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectations\BeFinal;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Pint\Pint;
use Zerotoprod\RatifyPlugins\Pint\PintRule;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\Rector\RectorRule;
use Zerotoprod\RatifyPlugins\Rector\RectorSet;

/* The architecture of this package, checked by its own plugins. What a folder may name is in tests/BoundaryTest.php. */
return new Ratify(
    root: __DIR__,
    define: [
        new CodeLivesIn(['Zerotoprod\RatifyPlugins', 'Zerotoprod\RatifyPlugins\<Plugin>', 'Zerotoprod\RatifyPlugins\Laravel\<Plugin>'], includingSubfolders: false),
        new EveryClass(new AllOf(new In(Layer::app), new OfKind(Kind::Class_)), must: new BeFinal, because: 'A plugin is configured, and not extended.', name: 'finalClasses'),
        new PestArch,
        new PhpStan(level: 9, paths: ['src', 'tests', 'ratify.php']),
        new Rector(paths: ['src', 'tests']),
        new Pint(preset: 'laravel'),
        new PintRule('method_argument_space', ['on_multiline' => 'ensure_fully_multiline', 'attribute_placement' => 'same_line']),
        // Nothing is left from debugging.
        new ForbiddenCall('debugging', calls: ['dd', 'ddd', 'dump', 'ray', 'var_dump'], message: 'Remove it.'),
        new ForbiddenCode('exit', message: 'Throw instead.', nodes: [Exit_::class]),
        new RectorRule(RemoveFuncCallRector::class, ['dd', 'dump', 'ray', 'var_dump']),
        new RectorSet(PestSetList::CODING_STYLE),
    ],
    namespaces: ['Zerotoprod\RatifyPlugins' => 'src'],
    skipping: [
        'tests/*/Fixtures',
        'tests/*/Foreign',
        'tests/*/Source',
        'tests/Project/app',
    ],
);
