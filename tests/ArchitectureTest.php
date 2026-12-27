<?php

use Tests\Project;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

PestArch::register(Architecture::load(Project::root().'/architecture.php'));
