<?php

declare(strict_types=1);

use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

$Architecture = Architecture::load(__DIR__.'/architecture.php');

return ['includes' => [$Architecture->plugin(PhpStan::class)->file($Architecture)]];
