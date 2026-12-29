<?php

use Rector\Config\RectorConfig;
use Zerotoprod\RatifyPlugins\Rector\RenameFunctionParamRector;

return RectorConfig::configure()->withRules([RenameFunctionParamRector::class]);
