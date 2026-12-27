<?php

namespace Zerotoprod\RatifyPlugins\Storage;

use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Signature;

/**
 * A class in the Read or Write layer of a store does one thing with it, and nothing else.
 *
 * Its one method is a single statement, with no branch, closure, function call or calculation, that begins once with what the store
 * begins with, such as Model::query() or a method of its facade. It takes values and DataModels. A read returns DataModels, whether
 * something is there, or what else the store says, and changes nothing. A write returns what the store says, and fails by throwing.
 *
 * @implements NodeCheck<InClassNode>
 */
final readonly class QueryRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  string  $method  the one that runs the query. The class has no other
     * @param  list<string>  $forbiddenSyntax  nodes that decide, calculate or defer
     * @param  list<string>  $inputClasses  what it may take besides scalars, values, enums and DataModels
     *
     * @throws InvalidArgumentException when `forbiddenSyntax` names what is not a node
     */
    public function __construct(
        private Boundaries $Boundaries,
        private Places $Places,
        private StoreCalls $StoreCalls,
        private Signature $Signature,
        private string $store,
        private string $method,
        private array $forbiddenSyntax,
        private array $inputClasses,
    ) {
        foreach ($forbiddenSyntax as $node) {
            $Boundaries->isA($node, Node::class) || throw new InvalidArgumentException("forbiddenSyntax names $node, which is not a node.");
        }
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Store = $this->StoreCalls->stores[$this->store];

        return array_map(
            fn (array $problem): Finding => new Finding($problem[1], $problem[0]),
            $this->problems($Store, $this->Places->isIn($Node->getClassReflection(), $Store->layers()[0]), $Node, $Scope),
        );
    }

    /** @return list<array{string, int}> each message and its line */
    private function problems(Store $Store, bool $isRead, InClassNode $InClassNode, Scope $Scope): array
    {
        $ClassReflection = $InClassNode->getClassReflection();
        $Class = $InClassNode->getOriginalNode();
        $ClassMethod = $Class->getMethod($this->method);

        if ($ClassMethod === null || count($Class->getMethods()) !== 1) {
            return [["A $Store->name query declares $this->method() and no other method.", $Class->getStartLine()]];
        }

        $line = $ClassMethod->getStartLine();
        $wrong = $this->Signature->wrongParameters($ClassReflection, $this->method, $this->inputClasses, arrays: true);
        $problems = array_map(fn (string $parameter): array => ["A $Store->name query takes values and DataModels, not \$$parameter.", $line], $wrong);
        $Type = $this->Signature->returns($ClassReflection, $this->method);

        if (! ($isRead && $this->Signature->isResult($Type)) && ! $this->Signature->isOneOf($Type, $isRead ? ['bool', ...$Store->readReturns] : $Store->writeReturns)) {
            $problems[] = [$isRead
                ? "A $Store->name read returns a DataModel, null, a list of DataModels or ".implode(' or ', ['a bool', ...$Store->readReturns]).'.'
                : "A $Store->name write returns ".implode(' or ', $Store->writeReturns).', and fails by throwing.', $line];
        }

        $statements = array_values(array_filter($ClassMethod->stmts ?? [], fn (Stmt $Stmt): bool => ! $Stmt instanceof Stmt\Nop));

        if (count($statements) !== 1 || (! $statements[0] instanceof Stmt\Return_ && ! $statements[0] instanceof Stmt\Expression)) {
            return [...$problems, ["A $Store->name query is a single statement.", $line]];
        }

        $begun = 0;

        foreach (new NodeFinder()->findInstanceOf($statements, Expr::class) as $Expr) {
            $begun += $this->StoreCalls->isBegun($Store, $Expr, $Scope) ? 1 : 0;
            $problem = $this->problem($Store, $Expr, $isRead, $wrong, $Scope);

            if ($problem !== null) {
                $problems[] = ["A $Store->name $problem", $Expr->getStartLine()];
            }
        }

        if ($begun !== 1) {
            $problems[] = ["A $Store->name query begins once, with {$Store->describe()}. This begins $begun times.", $statements[0]->getStartLine()];
        }

        return $problems;
    }

    /** @param  list<string>  $wrong  the parameters that it may not take */
    private function problem(Store $Store, Expr $Expr, bool $isRead, array $wrong, Scope $Scope): ?string
    {
        if (array_any($this->forbiddenSyntax, fn (string $node): bool => $Expr instanceof $node)) {
            return 'query has no branch, closure, function call or calculation.';
        }

        if ($Expr instanceof Expr\Variable) {
            return $Expr->name === 'this' ? 'query depends on its arguments alone.' : null;
        }

        if (! $Expr instanceof Expr\StaticCall && ! $Expr instanceof Expr\MethodCall) {
            return null;
        }

        $Root = $Expr;

        while ($Root instanceof Expr\MethodCall || $Root instanceof Expr\PropertyFetch) {
            $Root = $Root->var;
        }

        if ($this->StoreCalls->isBegun($Store, $Root, $Scope)) {
            return $Expr instanceof Expr\MethodCall && ! $Store->chains
                ? "query makes one call to {$Store->describe()}, and none on what that returns."
                : $this->problemOfMethod($Store, $Expr->name, $isRead) ?? ($this->isRelation($Expr, $Scope) ? 'query does not follow a relation. Join, or write another query.' : null);
        }

        $isAllowed = $Root instanceof Expr\StaticCall
            ? $Root->class instanceof Name && $this->isModelOfData($Scope->resolveName($Root->class), $Store)
            : $Root instanceof Expr\ClassConstFetch || ($Root instanceof Expr\Variable && ! in_array($Root->name, $wrong, true));

        return $isAllowed ? null : 'query calls only what begins it, DataModels, and what it takes.';
    }

    private function problemOfMethod(Store $Store, Node $Node, bool $isRead): ?string
    {
        if (! $Node instanceof Identifier) {
            return 'query names the methods it calls.';
        }

        if (Call::names($Store->forbiddenMethods, $Node->toString())) {
            return "query does not call {$Node->toString()}().";
        }

        return $isRead && ! Call::names($Store->readMethods, $Node->toString()) ? "read changes nothing, and does not call {$Node->toString()}()." : null;
    }

    private function isRelation(Expr $Expr, Scope $Scope): bool
    {
        return array_any($Scope->getType($Expr)->getObjectClassNames(), fn (string $class): bool => $this->Boundaries->isA($class, Relation::class));
    }

    /** Without DataModels, only what the store begins with is known not to be one. */
    private function isModelOfData(string $class, Store $Store): bool
    {
        return $this->Boundaries->knowsNouns() ? $this->Boundaries->isNounClass($class) : ! $this->Boundaries->isAny($class, array_keys($Store->begins));
    }
}
