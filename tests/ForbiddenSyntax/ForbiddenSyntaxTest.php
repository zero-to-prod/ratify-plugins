<?php

use PhpParser\Node\Expr\Match_;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\ForbiddenSyntax\ForbiddenSyntax;
use Zerotoprod\RatifyPlugins\ForbiddenSyntax\ForbiddenSyntaxRule;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertRecipeReports('codes', __DIR__.'/Fixtures/match.php');
});

it('refuses what would match nothing', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'nothing' => [fn () => new ForbiddenSyntax([], instead: 'No.', name: 'one'), 'one forbids nothing.'],
    'no node' => [fn () => new ForbiddenSyntaxRule('No.', ['Match_']), '`nodes` names Match_, which is not a node.'],
]);

it('applies only where a class that declaring selects is declared', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $Places = new Places(FixtureRuleTestCase::root());
    $declaring = new ClassMatcher($ReflectionProvider, $Places, new In('Fixtures\ForbiddenSyntaxDeclaring'));

    $this->assertReportsMarkedLines(
        new PlacedRule($Places, new ForbiddenSyntaxRule('No.', [Match_::class], $declaring)),
        __DIR__.'/Fixtures/declaring.php',
    );
});

it('passes declaring to the rule', function () {
    $rule = (new ForbiddenSyntax([Match_::class], instead: 'No.', name: 'one', declaring: new In('Fixtures\ForbiddenSyntaxDeclaring')))->define()[0] ?? null;

    expect($rule)->toBeInstanceOf(PhpStanRule::class);
    if ($rule instanceof PhpStanRule) {
        expect($rule->options)->toHaveKey('declaring');
    }
});
