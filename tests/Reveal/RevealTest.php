<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\Reveal\RevealRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports values opened where they should be passed on', function () {
    $this->assertReportsMarkedLines(RevealRule::class, __DIR__.'/Fixtures/RevealRule.php');
});
