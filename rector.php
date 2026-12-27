<?php

declare(strict_types=1);

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\Rector\Rector;

$Ratify = Ratify::load(__DIR__.'/ratify.php');

// Not parallel: the workers of Rector load PHPStan Turbo, which segfaults beside pcov.
return $Ratify->tool(Rector::class)->configure($Ratify)->withoutParallel();
