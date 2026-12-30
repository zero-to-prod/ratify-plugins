<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenComment;
use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenCommentRule;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\TokenCache;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $recipe, string $fixture) {
    $this->assertRecipeReports($recipe, __DIR__."/Fixtures/$fixture.php");
})->with([
    ['codes', 'arrayShape'], ['codes', 'attributeDescription'], ['codes', 'todo'],
]);

it('takes the tokens of the shared cache', function () {
    $this->useRecipes('codes');
    $rules = FixtureRuleTestCase::getContainer()->getServicesByTag(ForbiddenCommentRule::class);

    expect($rules)->not->toBeEmpty();

    foreach ($rules as $rule) {
        assert($rule instanceof PlacedRule);
        $check = new ReflectionProperty(PlacedRule::class, 'Check')->getValue($rule);

        if ($check instanceof ForbiddenCommentRule) {
            expect((new ReflectionProperty(ForbiddenCommentRule::class, 'tokens'))->getValue($check))->toBeInstanceOf(TokenCache::class);
        }
    }
});

it('reads comments with a token cache of its own', function () {
    $this->assertReportsMarkedLines(
        new PlacedRule(new Places, new ForbiddenCommentRule('No.', '/TODO/', tokens: new TokenCache), except: ['Fixtures\Comments\Allowed']),
        __DIR__.'/Fixtures/comments.php',
    );
});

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
