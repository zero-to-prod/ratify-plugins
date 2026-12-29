<?php

use Tests\RenameFunctionParam\RenameFunctionParamRectorTestCase;

pest()->extend(RenameFunctionParamRectorTestCase::class);

/* Each fixture is an input, then a line of dashes, then what the rule must make of it. */
it('renames a function parameter as expected', function (string $filePath) {
    $this->doTestFile($filePath);
})->with(fn (): Iterator => RenameFunctionParamRectorTestCase::fixtures());
