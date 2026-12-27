<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCodeRule;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

/** @param  list<string>  $nodes */
function forbiddenCodeRule(array $nodes = [], ?string $comments = null): ForbiddenCodeRule
{
    return new ForbiddenCodeRule(new Boundaries(FixtureRuleTestCase::createReflectionProvider()), new Places, 'No.', nodes: $nodes, comments: $comments);
}

it('reports the marked lines and nothing else', function (string $fixture) {
    $this->assertReportsMarkedLines(ForbiddenCodeRule::class, __DIR__."/Fixtures/$fixture.php");
})->with(['arrayShape', 'config', 'config-edges', 'dbFacade', 'formRequests', 'match', 'todo']);

it('refuses what would match nothing', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'nothing' => [fn () => new ForbiddenCode('one', message: 'No.'), 'one forbids nothing.'],
    'no node' => [fn () => forbiddenCodeRule(['Match_']), '`nodes` names Match_, which is not a node.'],
    'no pattern' => [fn () => forbiddenCodeRule(comments: 'TODO'), '`comments` is not a regular expression'],
]);
