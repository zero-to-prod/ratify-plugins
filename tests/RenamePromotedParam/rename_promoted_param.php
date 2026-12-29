<?php

use Rector\Config\RectorConfig;
use Zerotoprod\RatifyPlugins\Rector\RenamePromotedParamRector;

return RectorConfig::configure()->withRules([RenamePromotedParamRector::class]);
