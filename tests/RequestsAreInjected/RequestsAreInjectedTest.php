<?php

use Tests\PhpStan\FixtureRuleTestCase;

pest()->extend(FixtureRuleTestCase::class);

it('lets a request model be taken, and not built or checked by hand', function (string $fixture) {
    $this->assertRecipeReports('rawInput', __DIR__."/../$fixture");
})->with(['ForbiddenClass/Fixtures/formRequests.php', 'ModelConstruction/Fixtures/ModelConstructionRule-requests.php']);
