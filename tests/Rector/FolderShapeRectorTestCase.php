<?php

namespace Tests\Rector;

use Iterator;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

class FolderShapeRectorTestCase extends AbstractRectorTestCase
{
    public static function fixtures(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixtures/FolderShape');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixtures/folder_shape.php';
    }
}
