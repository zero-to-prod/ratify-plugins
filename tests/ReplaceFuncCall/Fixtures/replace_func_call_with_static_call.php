<?php

use Acme\Values\FolderNameValue;
use Rector\Config\RectorConfig;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRector;

return RectorConfig::configure()->withConfiguredRule(ReplaceFuncCallWithStaticCallRector::class, [
    ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [
        ['function' => 'str_ends_with', 'where' => ['needle' => '/'], 'class' => FolderNameValue::class, 'method' => 'matches', 'pass' => ['haystack']],
        ['function' => 'str_ends_with', 'where' => ['needle' => '#'], 'class' => 'Vendor\Anchor', 'method' => 'isEmpty'],
        // No `where` and no `pass`: every call, with what it was given.
        ['function' => 'json_encode', 'class' => 'Vendor\Json', 'method' => 'encode'],
        ['function' => 'in_array', 'where' => ['strict' => true], 'class' => 'Vendor\Lists', 'method' => 'has', 'pass' => ['haystack', 'needle']],
        ['function' => 'round', 'where' => ['precision' => -2], 'class' => 'Vendor\Money', 'method' => 'hundreds'],
    ],
]);
