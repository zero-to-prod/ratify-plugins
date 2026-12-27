<?php

use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

pest()->extend(FixtureRuleTestCase::class);

/** Finds each number, and each text, which becomes a number. */
function literalRule(): FileCheck
{
    return new readonly class implements FileCheck
    {
        public function findings(array $nodes, string $namespace, Scope $Scope): array
        {
            return [
                ...array_map(fn (Int_ $Int): Finding => new Finding($Int->getStartLine(), "A number in $namespace.", 'number'), Syntax::find($nodes, Int_::class)),
                ...array_map(fn (String_ $String): Finding => new Finding($String->getStartLine(), 'A text.', 'text', [[$String, new Int_(3)]]), Syntax::find($nodes, String_::class)),
            ];
        }
    };
}

it('reports each identifier once on a line', function () {
    $this->useRule(literalRule());
    $errors = $this->gatherAnalyserErrors([__DIR__.'/Fixtures/PlacedRule-fix.php']);

    expect(array_map(fn ($Error): string => "{$Error->getLine()} {$Error->getIdentifier()} {$Error->getMessage()}", $errors))->toBe([
        '5 app.number A number in Fixtures\PlacedRule.',
        '5 app.text A text.',
    ]);
});

it('applies the fixes of a line together', function () {
    $this->useRule(literalRule());
    $this->fix(__DIR__.'/Fixtures/PlacedRule-fix.php', __DIR__.'/Fixtures/PlacedRule-fix.php.fixed');
});
