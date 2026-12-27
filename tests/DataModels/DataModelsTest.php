<?php

use Acme\Fixture\Traits\DataModel;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\DataModels\DataModels;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\ClassRole;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

it('tells the rules what a DataModel is, and holds the folders of them to it', function () {
    $Ratify = broughtBy([new PestArch, new PhpStan(9, ['src']), new DataModels(DataModel::class, in: ['Acme\Planted\One', 'Acme\Planted\<Name>\Two'])]);

    expect(array_column($Ratify->all(ClassRole::class), 'classes', 'name'))->toBe(['dataModel' => [DataModel::class]])
        ->and(array_map(fn (EveryClass $Rule): string => $Rule->name, $Ratify->all(EveryClass::class)))->toBe(['dataModels', 'dataModels.kind'])
        ->and(json_encode($Ratify->all(EveryClass::class)[1]->Select))->toBe(json_encode(new In('Acme\Planted\One', 'Acme\Planted\<Name>\Two')));
});
