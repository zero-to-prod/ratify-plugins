<?php

namespace Tests\RenameFunctionParam;

use Iterator;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

class RenameFunctionParamRectorTestCase extends AbstractRectorTestCase
{
    public static function fixtures(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixtures/RenameFunctionParam');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/rename_function_param.php';
    }
}
