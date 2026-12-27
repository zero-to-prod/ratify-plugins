<?php

declare(strict_types=1);

use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\Rector\Rector;

$Architecture = Architecture::load(__DIR__.'/architecture.php');

return $Architecture->plugin(Rector::class)->configure($Architecture);
