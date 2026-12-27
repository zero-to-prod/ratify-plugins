<?php

namespace Tests\ReplaceFuncCall;

use Iterator;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

class ReplaceFuncCallWithStaticCallRectorTestCase extends AbstractRectorTestCase
{
    public static function fixtures(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixtures/ReplaceFuncCallWithStaticCall');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixtures/replace_func_call_with_static_call.php';
    }
}
