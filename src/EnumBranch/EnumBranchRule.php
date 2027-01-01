<?php

namespace Zerotoprod\RatifyPlugins\EnumBranch;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A method does not choose by comparing with the cases of an enum. Comparing more cases of one enum than `maxCases` allows is a lookup, and so is one case
 * in a method of the enum itself. A value read from a case, such as `Enum::case->value`, is that case. Only `===` and `!==` are read, so `==`, `match` and
 * `in_array()` are not.
 *
 * @implements NodeCheck<ClassMethod>
 */
final readonly class EnumBranchRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  string  $instead  what to do instead, which ends each message
     * @param  int  $maxCases  the most cases of one enum that a method may compare before it is a lookup
     */
    public function __construct(
        private ReflectionProvider $ReflectionProvider,
        private string $instead,
        private int $maxCases,
    ) {}

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $compared = [];

        foreach (Syntax::find($Node->stmts ?? [], BinaryOp::class) as $BinaryOp) {
            if ($BinaryOp instanceof BinaryOp\Identical || $BinaryOp instanceof BinaryOp\NotIdentical) {
                foreach ([$BinaryOp->left, $BinaryOp->right] as $Side) {
                    $case = $this->enumCase($Side, $Scope);

                    if ($case !== null) {
                        $compared[$case[0]][$case[1]] = true;
                    }
                }
            }
        }

        $self = $Scope->getClassReflection()?->getName();
        $findings = [];

        foreach ($compared as $enum => $cases) {
            if (count($cases) > $this->maxCases || $enum === $self) {
                $findings[] = new Finding($Node->getStartLine(), "This method chooses by the cases of $enum. $this->instead");
            }
        }

        return $findings;
    }

    /** @return array{0: string, 1: string}|null the enum and its case */
    private function enumCase(Expr $Expr, Scope $Scope): ?array
    {
        // A value read from a case, such as `Enum::case->value` or `Enum::case->label()`, is that case.
        $Case = $Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\NullsafePropertyFetch
            || $Expr instanceof Expr\MethodCall || $Expr instanceof Expr\NullsafeMethodCall
            ? $Expr->var
            : $Expr;

        if (! $Case instanceof Expr\ClassConstFetch || ! $Case->class instanceof Node\Name || ! $Case->name instanceof Node\Identifier) {
            return null;
        }

        $enum = $Scope->resolveName($Case->class);
        $name = $Case->name->toString();

        return $this->ReflectionProvider->hasClass($enum) && $this->ReflectionProvider->getClass($enum)->hasEnumCase($name) ? [$enum, $name] : null;
    }
}
