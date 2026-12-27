<?php

namespace Zerotoprod\RatifyPlugins\InlineDecision;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/**
 * Code branches on answers, and leaves working them out to another class.
 *
 * A condition may ask whether something is there, read a flag, or run a rule, action, query or call. It may
 * not compare two things, call a function, or do date or string work. The same goes for a bool that is assigned
 * or returned, which would otherwise hide the decision from the condition that reads it.
 *
 * `switch`, `match` and `??` are looked into. Loops and the closures that filter a list are left alone, as they page and select rather than decide. Any
 * other method is taken to be a value's own answer, so a decision made through one is not seen.
 *
 * @implements NodeCheck<Node>
 */
final readonly class InlineDecisionRule implements NodeCheck
{
    private const array comparisons = [
        BinaryOp\Identical::class, BinaryOp\NotIdentical::class, BinaryOp\Equal::class, BinaryOp\NotEqual::class,
        BinaryOp\Smaller::class, BinaryOp\SmallerOrEqual::class, BinaryOp\Greater::class, BinaryOp\GreaterOrEqual::class,
    ];

    private const array combinations = [
        BinaryOp\BooleanAnd::class, BinaryOp\BooleanOr::class,
        BinaryOp\LogicalAnd::class, BinaryOp\LogicalOr::class, BinaryOp\LogicalXor::class,
    ];

    /**
     * @internal
     *
     * @param  list<string>  $branching  functions that branch on their first argument
     * @param  list<string>  $computing  classes whose methods work out an answer from plain data, as a function does
     * @param  list<string>  $allowedFunctions  functions that only ask, such as is_null
     */
    public function __construct(
        private Boundaries $Boundaries,
        private array $branching,
        private array $computing,
        private array $allowedFunctions,
    ) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        return array_merge([], ...array_map(fn (Expr $Condition): array => $this->decisions($Condition, $Scope), $this->conditions($Node, $Scope)));
    }

    /** @return list<Expr> */
    private function conditions(Node $Node, Scope $Scope): array
    {
        if ($Node instanceof Stmt\If_ || $Node instanceof Stmt\ElseIf_ || $Node instanceof Expr\Ternary) {
            return [$Node->cond];
        }

        if ($Node instanceof Stmt\Switch_) {
            return [$Node->cond, ...array_filter(array_column($Node->cases, 'cond'))];
        }

        if ($Node instanceof Expr\Match_) {
            return [$Node->cond, ...array_merge([], ...array_map(fn (Node\MatchArm $MatchArm): array => $MatchArm->conds ?? [], array_values($Node->arms)))];
        }

        if ($Node instanceof Expr\FuncCall) {
            return $Node->name instanceof Name && in_array($Node->name->toLowerString(), $this->branching, true) && isset($Node->getArgs()[0])
                ? [$Node->getArgs()[0]->value]
                : [];
        }

        $isResult = $Node instanceof Expr\Assign || ($Node instanceof Stmt\Return_ && ! $Scope->isInAnonymousFunction());
        $Result = $isResult ? $Node->expr : null;

        return $Result !== null && $Scope->getType($Result)->isBoolean()->yes() ? [$Result] : [];
    }

    /** @return list<Finding> */
    private function decisions(Expr $Expr, Scope $Scope): array
    {
        if ($Expr instanceof Expr\BooleanNot) {
            return $this->decisions($Expr->expr, $Scope);
        }

        if ($Expr instanceof BinaryOp\Coalesce || ($Expr instanceof BinaryOp && in_array($Expr::class, self::combinations, true))) {
            return [...$this->decisions($Expr->left, $Scope), ...$this->decisions($Expr->right, $Scope)];
        }

        if ($Expr instanceof BinaryOp && in_array($Expr::class, self::comparisons, true)) {
            if ($this->isAbsence($Expr->right)) {
                return $this->decisions($Expr->left, $Scope);
            }

            return $this->isAbsence($Expr->left)
                ? $this->decisions($Expr->right, $Scope)
                : [$this->error('compares two things', $Expr)];
        }

        if ($Expr instanceof Expr\FuncCall && $Expr->name instanceof Name) {
            return in_array($Expr->name->toLowerString(), $this->allowedFunctions, true) ? [] : [$this->error("calls {$Expr->name->toString()}()", $Expr)];
        }

        if (($Expr instanceof Expr\Assign && ! $Scope->getType($Expr->expr)->isBoolean()->yes()) || $Expr instanceof Expr\Cast\Bool_) {
            // The assignment of a bool is a condition of its own.
            return $this->decisions($Expr->expr, $Scope);
        }

        $Call = $Expr instanceof Expr\New_ ? null : Call::of($Expr, $Scope);
        $class = array_find($Call?->classes() ?? [], fn (string $class): bool => $this->Boundaries->isAny($class, $this->computing));

        return $class === null ? [] : [$this->error("calls $class", $Expr)];
    }

    /** What a thing is compared with to ask whether it is there, or what the answer was. */
    private function isAbsence(Expr $Expr): bool
    {
        return ($Expr instanceof Expr\ConstFetch && in_array($Expr->name->toLowerString(), ['null', 'true', 'false'], true))
            || ($Expr instanceof Expr\Array_ && $Expr->items === [])
            || ($Expr instanceof String_ && $Expr->value === '');
    }

    private function error(string $does, Expr $Expr): Finding
    {
        return new Finding($Expr->getStartLine(), "This decision $does inline. Move it to a class that decides.");
    }
}
