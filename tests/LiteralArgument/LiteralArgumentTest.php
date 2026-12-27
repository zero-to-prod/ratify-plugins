<?php

use Acme\Fixture\Routes\Web;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\LiteralArgument\LiteralArgumentRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $fixture) {
    $this->assertReportsMarkedLines(LiteralArgumentRule::class, __DIR__."/Fixtures/$fixture.php");
})->with(['routePath', 'requestPath', 'requestPattern']);

it('rewrites what has one rewrite', function (string $fixture) {
    $this->useRule(LiteralArgumentRule::class);
    $this->fix(__DIR__."/Fixtures/$fixture.php", __DIR__."/Fixtures/$fixture.php.fixed");
})->with(['routePath-fix', 'requestPath-fix']);

it('refuses a text that is not a regular expression', function () {
    new LiteralArgumentRule('No', [Web::class => null], calls: [], text: '/');
})->throws(InvalidArgumentException::class, '`text` is not a regular expression');
