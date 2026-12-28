<?php

namespace Zerotoprod\RatifyPlugins\OneCall;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassMethodsNode;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * A class makes one of some calls, once, outside any loop, closure and constructor. What is called on the result of such a call belongs
 * to the same operation.
 *
 * The type of what a call is made on is known inside a method, so the calls are collected as PHPStan reads the class, and counted when it
 * has read all of it.
 *
 * @implements NodeCheck<Node>
 */
final class OneCallRule implements NodeCheck
{
    /** Code that runs what is in it more than once, or later. */
    private const array repeating = [
        Stmt\For_::class, Stmt\Foreach_::class, Stmt\While_::class, Stmt\Do_::class,
        Expr\Closure::class, Expr\ArrowFunction::class,
    ];

    private readonly CallList $CallList;

    /** @var array<string, array<string, array{string, Node}>> the calls of each class that is being read, each with the file it is written in, by where it begins */
    private array $calls = [];

    /** @var array<string, list<array{string, Node}>> the loops, closures and constructors of each, with the file, which for those of a trait is another */
    private array $repeats = [];

    /**
     * @internal
     *
     * @param  array<int|string, mixed>  $calls  as CallList takes them
     * @param  list<string>  $mayMatchNothing
     */
    public function __construct(
        ReflectionProvider $ReflectionProvider,
        Places $Places,
        array $calls,
        private readonly string $instead,
        array $mayMatchNothing = [],
    ) {
        $this->CallList = new CallList($Places, $calls);
        $this->CallList->assertExist($ReflectionProvider, $mayMatchNothing);
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        // @phpstan-ignore phpstanApi.instanceofAssumption
        if ($Node instanceof InClassNode) {
            $this->calls[$Node->getClassReflection()->getName()] = [];
            $this->repeats[$Node->getClassReflection()->getName()] = [];

            return [];
        }

        // @phpstan-ignore phpstanApi.instanceofAssumption
        if ($Node instanceof ClassMethodsNode) {
            return $this->counted($Node, $Scope->getFile());
        }

        $class = array_key_last($this->calls);

        if ($class === null) {
            return [];
        }

        $file = $Scope->getTraitReflection()?->getFileName() ?? $Scope->getFile();

        if (in_array($Node::class, self::repeating, true) || ($Node instanceof Stmt\ClassMethod && $Node->name->toLowerString() === '__construct')) {
            $this->repeats[$class][] = [$file, $Node];
        }

        $Call = $Node instanceof Expr ? Call::visited($Node, $Scope) : null;

        if ($Call !== null && $this->CallList->match($Call) !== null
            && ! array_any($Call->receivers(), fn (Call $Receiver): bool => $this->CallList->match($Receiver) !== null)) {
            $this->calls[$class]["$file:{$Call->Node->getStartFilePos()}"] = [$file, $Call->Node];
        }

        return [];
    }

    /** @return list<Finding> */
    private function counted(ClassMethodsNode $ClassMethodsNode, string $file): array
    {
        $ClassReflection = $ClassMethodsNode->getClassReflection();

        // A class without a name is part of the one that holds it.
        if ($ClassReflection->isAnonymous()) {
            return [];
        }

        $calls = $this->calls[$ClassReflection->getName()] ?? [];
        $repeats = $this->repeats[$ClassReflection->getName()] ?? [];
        unset($this->calls[$ClassReflection->getName()], $this->repeats[$ClassReflection->getName()]);

        if (! $ClassReflection->isClass() || $ClassReflection->isAbstract()) {
            return [];
        }

        $Class = $ClassMethodsNode->getClass();
        $findings = count($calls) === 1 ? [] : [new Finding($Class->getStartLine(), "$this->instead This makes ".count($calls).'.')];

        foreach ($calls as [$in, $Call]) {
            $isRepeated = array_any($repeats, fn (array $repeat): bool => $repeat[0] === $in
                && $repeat[1]->getStartFilePos() <= $Call->getStartFilePos() && $repeat[1]->getEndFilePos() >= $Call->getEndFilePos());

            if ($isRepeated) {
                // The line of a trait's is of another file, so that is said of the class.
                $findings[] = new Finding(($in === $file ? $Call : $Class)->getStartLine(), "$this->instead This call is in a loop, closure or constructor.");
            }
        }

        return $findings;
    }
}
