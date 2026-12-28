<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCodeRule;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $recipe, string $fixture) {
    $this->assertRecipeReports($recipe, __DIR__."/Fixtures/$fixture.php");
})->with([
    ['codes', 'arrayShape'], ['codes', 'attributeDescription'], ['codes', 'dbFacade'], ['codes', 'match'], ['codes', 'todo'],
    ['config', 'config'], ['config', 'config-edges'],
]);

it('reports a comment in the namespaces that it is about alone', function () {
    $this->assertReportsMarkedLines(
        new PlacedRule(new Places, new ForbiddenCodeRule(new Places, 'No.', comments: '/TODO/'), except: ['Fixtures\Comments\Allowed']),
        __DIR__.'/Fixtures/comments.php',
    );
});

it('refuses what would match nothing', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'nothing' => [fn () => new ForbiddenCode('one', message: 'No.'), 'one forbids nothing.'],
    'no node' => [fn () => new ForbiddenCodeRule(new Places, 'No.', nodes: ['Match_']), '`nodes` names Match_, which is not a node.'],
    'no pattern' => [fn () => new ForbiddenCodeRule(new Places, 'No.', comments: 'TODO'), '`comments` is not a regular expression'],
]);
