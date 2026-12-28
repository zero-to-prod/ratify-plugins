<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenOperation;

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

/** These operators are not applied to something of this name. */
final readonly class ForbiddenOperationRule implements FileCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $operators
     * @param  string  $namesMatching  a regular expression for the names
     * @param  string  $operand  `literal` or `any`
     *
     * @throws InvalidArgumentException when `namesMatching` is not a regular expression
     */
    public function __construct(
        private array $operators,
        private string $namesMatching,
        private string $instead,
        private string $operand = 'any',
    ) {
        Syntax::assertPattern($namesMatching, '`namesMatching`');
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        return array_values(array_map(
            fn (Expr $Expr): Finding => new Finding($Expr->getStartLine(), $this->instead),
            array_filter(Syntax::find($nodes, Expr::class), $this->isForbidden(...)),
        ));
    }

    private function isForbidden(Expr $Expr): bool
    {
        if (! in_array($this->operatorOf($Expr), $this->operators, true)) {
            return false;
        }

        $isNamed = fn (Expr $Expr): bool => preg_match($this->namesMatching, $this->nameOf($Expr) ?? '') === 1;
        $isOperand = fn (Expr $Expr): bool => $this->operand === 'any' || $Expr instanceof Int_ || $Expr instanceof Float_;

        if ($Expr instanceof Expr\BinaryOp) {
            return ($isNamed($Expr->left) && $isOperand($Expr->right)) || ($isNamed($Expr->right) && $isOperand($Expr->left));
        }

        if ($Expr instanceof Expr\AssignOp) {
            return $isNamed($Expr->var) && $isOperand($Expr->expr);
        }

        return ($Expr instanceof Expr\PreInc || $Expr instanceof Expr\PostInc || $Expr instanceof Expr\PreDec || $Expr instanceof Expr\PostDec) && $isNamed($Expr->var);
    }

    private function operatorOf(Expr $Expr): ?string
    {
        if ($Expr instanceof Expr\BinaryOp) {
            return $Expr->getOperatorSigil() === '<>' ? '!=' : $Expr->getOperatorSigil();
        }

        return match (true) {
            $Expr instanceof Expr\AssignOp\Plus, $Expr instanceof Expr\PreInc, $Expr instanceof Expr\PostInc => '+',
            $Expr instanceof Expr\AssignOp\Minus, $Expr instanceof Expr\PreDec, $Expr instanceof Expr\PostDec => '-',
            $Expr instanceof Expr\AssignOp\Mul => '*',
            $Expr instanceof Expr\AssignOp\Div => '/',
            $Expr instanceof Expr\AssignOp\Mod => '%',
            $Expr instanceof Expr\AssignOp\Pow => '**',
            $Expr instanceof Expr\AssignOp\Concat => '.',
            $Expr instanceof Expr\AssignOp\BitwiseAnd => '&',
            $Expr instanceof Expr\AssignOp\BitwiseOr => '|',
            $Expr instanceof Expr\AssignOp\BitwiseXor => '^',
            $Expr instanceof Expr\AssignOp\ShiftLeft => '<<',
            $Expr instanceof Expr\AssignOp\ShiftRight => '>>',
            $Expr instanceof Expr\AssignOp\Coalesce => '??',
            default => null,
        };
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
