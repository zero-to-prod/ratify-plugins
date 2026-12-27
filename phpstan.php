<?php

declare(strict_types=1);

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

$Ratify = Ratify::load(__DIR__.'/ratify.php');

return ['includes' => [$Ratify->tool(PhpStan::class)->file($Ratify)]];
