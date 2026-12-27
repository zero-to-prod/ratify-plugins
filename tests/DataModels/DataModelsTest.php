<?php

use Acme\Fixture\Traits\DataModel;
use Zerotoprod\Ratify\PluginSet;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\DataModels\DataModels;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\ClassRole;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

it('tells the rules what a DataModel is, and holds the folders of them to it', function () {
    $PluginSet = new PluginSet([new PestArch, new PhpStan(9, ['src']), new DataModels(DataModel::class, in: ['Acme\Planted\One', 'Acme\Planted\<Name>\Two'])]);

    expect(array_column($PluginSet->read(ClassRole::class), 'classes', 'name'))->toBe(['dataModel' => [DataModel::class]])
        ->and(array_map(fn (Rule $Rule): string => $Rule->name, $PluginSet->read(Rule::class)))->toBe(['dataModels.kind', 'dataModels'])
        ->and(json_encode($PluginSet->read(Rule::class)[0]->select))->toBe(json_encode(new In('Acme\Planted\One', 'Acme\Planted\<Name>\Two')));
});
