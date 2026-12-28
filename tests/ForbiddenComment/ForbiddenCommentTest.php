<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenComment;
use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenCommentRule;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $recipe, string $fixture) {
    $this->assertRecipeReports($recipe, __DIR__."/Fixtures/$fixture.php");
})->with([
    ['codes', 'arrayShape'], ['codes', 'attributeDescription'], ['codes', 'todo'],
]);

it('reports a comment in the namespaces that it is about alone', function () {
    $this->assertReportsMarkedLines(
        new PlacedRule(new Places, new ForbiddenCommentRule('No.', '/TODO/'), except: ['Fixtures\Comments\Allowed']),
        __DIR__.'/Fixtures/comments.php',
    );
});

it('refuses what would match nothing', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no pattern' => [fn () => new ForbiddenCommentRule('No.', 'TODO'), '`matching` is not a regular expression'],
]);

it('refuses a comment rule that would match nothing', function () {
    expect(fn () => new ForbiddenComment('TODO', 'No.', 'one'))->toThrow(InvalidArgumentException::class, '`matching` is not a regular expression');
});
