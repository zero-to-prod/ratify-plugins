<?php

use Tests\RenamePromotedParam\RenamePromotedParamRectorTestCase;

pest()->extend(RenamePromotedParamRectorTestCase::class);

/* Each fixture is an input, then a line of dashes, then what the rule must make of it. */
it('renames a promoted parameter as expected', function (string $filePath) {
    $this->doTestFile($filePath);
})->with(fn (): Iterator => RenamePromotedParamRectorTestCase::fixtures());
