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
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenSyntax\ForbiddenSyntax;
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
        // Each plugin folder has the plugin of its name, which a definition registers.
        new EveryClass(new Named('Zerotoprod\RatifyPlugins\<Plugin>\<Plugin>'), must: new BeFinal, because: 'A folder of a plugin has the plugin of its name.', name: 'pluginOfEachFolder', eachFolder: 'Zerotoprod\RatifyPlugins\<Plugin>', exceptFolders: 'Zerotoprod\RatifyPlugins\Laravel'),
        new EveryClass(new Named('Zerotoprod\RatifyPlugins\Laravel\<Plugin>\<Plugin>'), must: new BeFinal, because: 'A folder of a Laravel plugin has the plugin of its name.', name: 'pluginOfEachLaravelFolder', eachFolder: 'Zerotoprod\RatifyPlugins\Laravel\<Plugin>'),
        new PestArch,
        new PhpStan(['src', 'tests', 'ratify.php'], level: 9),
        new Rector(paths: ['src', 'tests']),
        new Pint('laravel'),
        new PintRule('method_argument_space', ['on_multiline' => 'ensure_fully_multiline', 'attribute_placement' => 'same_line']),
        // Nothing is left from debugging.
        new ForbiddenCall(['dd', 'ddd', 'dump', 'ray', 'var_dump'], instead: 'Remove it.', name: 'debugging'),
        new ForbiddenSyntax([Exit_::class], instead: 'Throw instead.', name: 'exit'),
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
