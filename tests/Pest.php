<?php

use Tests\Project;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

PestArch::listFunctions();

/**
 * A definition of the project of the fixtures with these, to read what they bring.
 *
 * @param  list<Contribution|Preset>  $define
 */
function broughtBy(array $define): Ratify
{
    return new Ratify(Project::root().'/tests/Project', $define, ['Acme\Fixture' => 'app']);
}
