<?php

namespace Zerotoprod\RatifyPlugins\ArithmeticOnName;

use InvalidArgumentException;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** What has one of these names is counted by a class of the project's own, not where it is read. */
final readonly class ArithmeticOnNameRule implements FileCheck
{
    private const array operators = [
        Expr\BinaryOp\Plus::class => '+', Expr\AssignOp\Plus::class => '+', Expr\PreInc::class => '+', Expr\PostInc::class => '+',
        Expr\BinaryOp\Minus::class => '-', Expr\AssignOp\Minus::class => '-', Expr\PreDec::class => '-', Expr\PostDec::class => '-',
        Expr\BinaryOp\Mul::class => '*', Expr\AssignOp\Mul::class => '*',
        Expr\BinaryOp\Div::class => '/', Expr\AssignOp\Div::class => '/',
        Expr\BinaryOp\Mod::class => '%', Expr\AssignOp\Mod::class => '%',
        Expr\BinaryOp\Pow::class => '**', Expr\AssignOp\Pow::class => '**',
    ];

    /**
     * @internal
     *
     * @param  string  $names  a regular expression for the names
     * @param  list<string>  $use  the classes that count, for the message
     * @param  list<string>  $operators
     * @param  string  $operand  `literal` or `any`
     *
     * @throws InvalidArgumentException when `names` is not a regular expression
     */
    public function __construct(private string $names, private array $use, private array $operators = ['+', '-'], private string $operand = 'literal')
    {
        Syntax::assertPattern($names, 'names');
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        return array_map(
            fn (Expr $Expr): Finding => new Finding($Expr->getStartLine(), 'Use '.implode(' or ', $this->use).'.'),
            array_filter(Syntax::find($nodes, Expr::class), $this->counts(...)),
        );
    }

    private function counts(Expr $Expr): bool
    {
        if (! in_array(self::operators[$Expr::class] ?? null, $this->operators, true)) {
            return false;
        }

        $isNamed = fn (?Expr $Expr): bool => $Expr !== null && preg_match($this->names, $this->nameOf($Expr) ?? '') === 1;
        $isOperand = fn (Expr $Expr): bool => $this->operand === 'any' || $Expr instanceof Int_ || $Expr instanceof Float_;

        if ($Expr instanceof Expr\BinaryOp) {
            return ($isNamed($Expr->left) && $isOperand($Expr->right)) || ($isNamed($Expr->right) && $isOperand($Expr->left));
        }

        if ($Expr instanceof Expr\AssignOp) {
            return $isNamed($Expr->var) && $isOperand($Expr->expr);
        }

        return ($Expr instanceof Expr\PreInc || $Expr instanceof Expr\PostInc || $Expr instanceof Expr\PreDec || $Expr instanceof Expr\PostDec) && $isNamed($Expr->var);
    }

    /** The name an expression reads, or null. */
    private function nameOf(Expr $Expr): ?string
    {
        if ($Expr instanceof Expr\Variable) {
            return is_string($Expr->name) ? $Expr->name : null;
        }

        if ($Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\NullsafePropertyFetch) {
            return $Expr->name instanceof Identifier ? $Expr->name->toString() : null;
        }

        return $Expr instanceof Expr\ArrayDimFetch && $Expr->dim instanceof String_ ? $Expr->dim->value : null;
    }
}
