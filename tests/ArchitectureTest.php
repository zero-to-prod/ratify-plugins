<?php

use Tests\Project;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

PestArch::register(Ratify::load(Project::root().'/ratify.php'));
