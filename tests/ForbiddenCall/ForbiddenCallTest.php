<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCallRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $fixture) {
    $this->assertReportsMarkedLines(ForbiddenCallRule::class, __DIR__."/Fixtures/$fixture");
})->with(['ForbiddenCallRule-headers.php', 'ForbiddenCallRule-input.php', 'ForbiddenCallRule-validator.php']);
