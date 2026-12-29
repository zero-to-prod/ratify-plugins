<?php

namespace Tests\RenamePromotedParam;

use Iterator;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

class RenamePromotedParamRectorTestCase extends AbstractRectorTestCase
{
    public static function fixtures(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixtures/RenamePromotedParam');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/rename_promoted_param.php';
    }
}
