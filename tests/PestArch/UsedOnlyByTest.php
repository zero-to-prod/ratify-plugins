<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectations\BeUsedOnlyBy;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

// A folder given whole lets its classes use one another, so the check keeps classes apart unless the folder is named.
it('checks a folder of classes that use one another against what is named', function (array $expectation, bool $passes) {
    $results = PlantedProject::results([
        'src/Pages/A.php' => "<?php\n\nnamespace Acme\Planted\Pages;\n\nclass A {}\n",
        'src/Pages/B.php' => "<?php\n\nnamespace Acme\Planted\Pages;\n\nclass B { public ?A \$a = null; }\n",
    ], [new PestArch, new EveryClass(new In('Acme\Planted\Pages'), must: new BeUsedOnlyBy(...$expectation), because: 'So.', name: 'pages')]);

    expect($results['pages'])->toBe($passes);
})->with([
    'a sibling uses it, and nothing is named' => [[], false],
    'a sibling uses it, and its folder is named' => [['Acme\Planted\Pages'], true],
]);

it('fails for a class of a named folder that a class outside it uses', function () {
    $results = PlantedProject::results([
        'src/Pages/A.php' => "<?php\n\nnamespace Acme\Planted\Pages;\n\nclass A {}\n",
        'src/Other/C.php' => "<?php\n\nnamespace Acme\Planted\Other;\n\nclass C { public ?\Acme\Planted\Pages\A \$a = null; }\n",
    ], [new PestArch, new EveryClass(new In('Acme\Planted\Pages'), must: new BeUsedOnlyBy('Acme\Planted\Pages'), because: 'So.', name: 'pages')]);

    expect($results['pages'])->toBeFalse();
});
