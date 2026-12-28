<?php

use Tests\PhpStan\FixtureRuleTestCase;

pest()->extend(FixtureRuleTestCase::class);

it('reports a call that was for debugging, and what ends the process', function () {
    $this->assertRecipeReports('debugging', __DIR__.'/Fixtures/debugging.php');
});
