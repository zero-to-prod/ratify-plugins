<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCode;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PhpToken;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** Code that the project does without, by what it names or how it is written. It reads what is written, and no types. */
final readonly class ForbiddenCodeRule implements FileCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $classes  classes and namespaces
     * @param  list<string>  $nodes
     * @param  string|null  $comments  a regular expression
     * @param  ClassMatcher|null  $of  the classes it is about
     *
     * @throws InvalidArgumentException when `nodes` names no node, or `comments` is not a regular expression
     */
    public function __construct(
        private Places $Places,
        private string $message,
        private array $classes = [],
        private array $nodes = [],
        private ?string $comments = null,
        private ?ClassMatcher $of = null,
    ) {
        $comments === null || Syntax::assertPattern($comments, '`comments`');

        foreach ($nodes as $node) {
            is_a($node, Node::class, true) || throw new InvalidArgumentException("`nodes` names $node, which is not a node.");
        }
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        if (! $this->selects($nodes)) {
            return [];
        }

        return array_map(fn (int $line): Finding => new Finding($line, $this->message), [
            ...array_column(array_filter($this->classes === [] ? [] : $this->names($nodes), fn (array $name): bool => $this->Places->isIn($name[0], ...$this->classes)), 1),
            ...array_map(fn (Node $Node): int => $Node->getStartLine(), new NodeFinder()->find($nodes, $this->isForbidden(...))),
            ...$this->comments === null ? [] : $this->comments($this->comments, $namespace, $Scope),
        ]);
    }

    private function isForbidden(Node $Node): bool
    {
        return array_any($this->nodes, fn (string $node): bool => $Node instanceof $node);
    }

    /**
     * Whether the namespace declares a class that `of` selects. Every namespace without it.
     *
     * @param  array<Node>  $nodes
     */
    private function selects(array $nodes): bool
    {
        $of = $this->of;

        if ($of === null) {
            return true;
        }

        return array_any(
            Syntax::find($nodes, ClassLike::class),
            fn (ClassLike $ClassLike): bool => $ClassLike->name !== null && $of->matches((string) $ClassLike->namespacedName),
        );
    }

    /**
     * @param  array<Node>  $nodes
     * @return list<array{string, int}> the full name of each class and its line
     */
    private function names(array $nodes): array
    {
        $names = [];
        $skipped = [];

        foreach (Syntax::find($nodes, GroupUse::class) as $GroupUse) {
            $skipped[spl_object_id($GroupUse->prefix)] = true;

            foreach ($GroupUse->uses as $UseItem) {
                $skipped[spl_object_id($UseItem->name)] = true;
                $names[] = ["$GroupUse->prefix\\$UseItem->name", $UseItem->getStartLine()];
            }
        }

        // The name of a function or constant may read like that of a class.
        foreach ([...Syntax::find($nodes, Expr\FuncCall::class), ...Syntax::find($nodes, Expr\ConstFetch::class)] as $Expr) {
            $skipped[spl_object_id($Expr->name)] = true;
        }

        foreach (Syntax::find($nodes, Name::class) as $Name) {
            if (! isset($skipped[spl_object_id($Name)])) {
                $names[] = [$Name->toString(), $Name->getStartLine()];
            }
        }

        return $names;
    }

    /**
     * The lines of the namespace whose comments match. They are read from the tokens of the file, as the tree drops some. What comes
     * before the first namespace is of the first.
     *
     * @return list<int>
     */
    private function comments(string $pattern, string $namespace, Scope $Scope): array
    {
        $PhpTokens = PhpToken::tokenize((string) file_get_contents($Scope->getFile()));
        $declared = [];

        foreach ($PhpTokens as $index => $PhpToken) {
            if (! $PhpToken->is(T_NAMESPACE)) {
                continue;
            }

            $Name = array_find(array_slice($PhpTokens, $index + 1), fn (PhpToken $Next): bool => ! $Next->isIgnorable());
            // `namespace\foo()` is a name, and declares none.
            $Name === null || $Name->is(T_NS_SEPARATOR) || $declared[$index] = $Name->text === '{' ? '' : $Name->text;
        }

        $current = $declared === [] ? '' : reset($declared);
        $lines = [];

        foreach ($PhpTokens as $index => $PhpToken) {
            $current = $declared[$index] ?? $current;

            if ($current === $namespace && $PhpToken->is([T_COMMENT, T_DOC_COMMENT]) && preg_match_all($pattern, $PhpToken->text, $matches, PREG_OFFSET_CAPTURE) > 0) {
                array_push($lines, ...array_map(fn (array $match): int => $PhpToken->line + substr_count($PhpToken->text, "\n", 0, $match[1]), $matches[0]));
            }
        }

        return $lines;
    }
}
