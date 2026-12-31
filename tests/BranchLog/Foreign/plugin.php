<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\Laravel\BranchLog\BranchLog;

return new BranchLog(in: [ForeignLayer::actions]);
