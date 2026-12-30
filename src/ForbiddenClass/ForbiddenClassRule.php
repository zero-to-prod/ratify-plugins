<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenClass;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\GroupUse;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** Classes and namespaces that the project does without, by what it names. It reads what is written, and no types. */
final readonly class ForbiddenClassRule implements FileCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $classes  classes and namespaces
     * @param  ClassMatcher|null  $declaring  the classes it is about, by the namespaces that declare one
     */
    public function __construct(
        private Places $Places,
        private string $instead,
        private array $classes,
        private ?ClassMatcher $declaring = null,
    ) {}

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        if (! $this->selects($nodes)) {
            return [];
        }

        return array_map(
            fn (int $line): Finding => new Finding($line, $this->instead),
            array_column(
                array_filter($this->names($nodes), fn (array $name): bool => $this->Places->isIn($name[0], ...$this->classes)),
                1,
            ),
        );
    }

    /**
     * Whether the namespace declares a class that `declaring` selects. Every namespace without it.
     *
     * @param  array<Node>  $nodes
     */
    private function selects(array $nodes): bool
    {
        $declaring = $this->declaring;

        if ($declaring === null) {
            return true;
        }

        return array_any(
            Syntax::find($nodes, ClassLike::class),
            fn (ClassLike $ClassLike): bool => $ClassLike->name !== null && $declaring->matches((string) $ClassLike->namespacedName),
        );
    }

    /**
     * @param  array<Node>  $nodes
     * @return list<array{string, int}> the full name of each class and its line
     */
    private function names(array $nodes): array
    {
        $groupUses = [];
        $names = [];
        $skipped = [];

        Syntax::finder()->find($nodes, function (Node $Node) use (&$groupUses, &$names, &$skipped): bool {
            if ($Node instanceof GroupUse) {
                $skipped[spl_object_id($Node->prefix)] = true;

                foreach ($Node->uses as $UseItem) {
                    $skipped[spl_object_id($UseItem->name)] = true;
                    $groupUses[] = ["$Node->prefix\\$UseItem->name", $UseItem->getStartLine()];
                }
            } elseif ($Node instanceof Expr\FuncCall || $Node instanceof Expr\ConstFetch) {
                // The name of a function or constant may read like that of a class.
                $skipped[spl_object_id($Node->name)] = true;
            } elseif ($Node instanceof Name && ! isset($skipped[spl_object_id($Node)])) {
                $names[] = [$Node->toString(), $Node->getStartLine()];
            }

            return false;
        });

        return [...$groupUses, ...$names];
    }
}
