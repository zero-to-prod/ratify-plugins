<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenComment;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PhpToken;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;
use Zerotoprod\RatifyPlugins\PhpStan\TokenCache;

/** Comments that the project does without, by what they hold. */
final readonly class ForbiddenCommentRule implements FileCheck
{
    /**
     * @internal
     *
     * @param  string  $matching  a regular expression
     * @param  ClassMatcher|null  $declaring  the classes it is about, by the namespaces that declare one
     *
     * @throws InvalidArgumentException when `matching` is not a regular expression
     */
    public function __construct(
        private string $instead,
        private string $matching,
        private ?ClassMatcher $declaring = null,
        private ?TokenCache $tokens = null,
    ) {
        Syntax::assertPattern($matching, '`matching`');
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        if (! $this->selects($nodes)) {
            return [];
        }

        return array_map(
            fn (int $line): Finding => new Finding($line, $this->instead),
            $this->comments($this->matching, $namespace, $Scope),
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
     * The lines of the namespace whose comments match. They are read from the tokens of the file, as the tree drops some. What comes
     * before the first namespace is of the first.
     *
     * @return list<int>
     */
    private function comments(string $pattern, string $namespace, Scope $Scope): array
    {
        $PhpTokens = $this->tokens?->tokens($Scope->getFile()) ?? PhpToken::tokenize((string) file_get_contents($Scope->getFile()));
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
