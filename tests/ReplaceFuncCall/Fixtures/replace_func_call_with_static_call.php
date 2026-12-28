<?php

use Acme\Values\FolderNameValue;
use Rector\Config\RectorConfig;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\Replacement;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRector;

return RectorConfig::configure()->withConfiguredRule(ReplaceFuncCallWithStaticCallRector::class, [
    ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [
        new Replacement('str_ends_with', FolderNameValue::class, 'matches', ['needle' => '/'], ['haystack']),
        new Replacement('str_ends_with', 'Vendor\Anchor', 'isEmpty', ['needle' => '#']),
        // No `where` and no `pass`: every call, with what it was given.
        new Replacement('json_encode', 'Vendor\Json', 'encode'),
        new Replacement('in_array', 'Vendor\Lists', 'has', ['strict' => true], ['haystack', 'needle']),
        new Replacement('round', 'Vendor\Money', 'hundreds', ['precision' => -2]),
    ],
]);
