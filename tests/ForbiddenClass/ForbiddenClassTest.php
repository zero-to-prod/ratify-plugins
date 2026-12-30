<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\ForbiddenClass\ForbiddenClass;
use Zerotoprod\RatifyPlugins\ForbiddenClass\ForbiddenClassRule;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $recipe, string $fixture) {
    $this->assertRecipeReports($recipe, __DIR__."/Fixtures/$fixture.php");
})->with([
    ['codes', 'dbFacade'], ['rawInput', 'formRequests'], ['config', 'config'], ['config', 'config-edges'],
]);

it('reports classes, and not names of functions or constants that read like one', function () {
    $Places = new Places(FixtureRuleTestCase::root());

    $this->assertReportsMarkedLines(
        new ForbiddenClassRule($Places, 'No.', ['Illuminate\Support\Facades\DB', 'strlen', 'PHP_EOL']),
        __DIR__.'/Fixtures/names.php',
    );
});

it('refuses what would match nothing', function () {
    expect(fn () => new ForbiddenClass([], instead: 'No.', name: 'one'))->toThrow(InvalidArgumentException::class, 'one forbids nothing.');
});

it('applies only where a class that declaring selects is declared', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $Places = new Places(FixtureRuleTestCase::root());
    $declaring = new ClassMatcher($ReflectionProvider, $Places, new In('Fixtures\ForbiddenClassDeclaring'));

    $this->assertReportsMarkedLines(
        new PlacedRule($Places, new ForbiddenClassRule($Places, 'No.', ['Illuminate\Support\Facades\DB'], $declaring)),
        __DIR__.'/Fixtures/declaring.php',
    );
});

it('passes declaring to the rule', function () {
    $rule = (new ForbiddenClass(['DB'], instead: 'No.', name: 'one', declaring: new In('Fixtures\ForbiddenClassDeclaring')))->define()[0] ?? null;

    expect($rule)->toBeInstanceOf(PhpStanRule::class);
    if ($rule instanceof PhpStanRule) {
        expect($rule->options)->toHaveKey('declaring');
    }
});
