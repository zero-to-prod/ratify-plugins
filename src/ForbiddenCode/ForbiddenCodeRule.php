<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCode;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PhpToken;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** Code that the project does without, by what it names or how it is written. It reads what is written, and no types. */
final readonly class ForbiddenCodeRule implements FileCheck
{
    /** What a variable or property that holds the container is called, in lower case, and what returns it. */
    private const array containers = ['app', 'application', 'container', 'laravel', 'getinstance'];

    /**
     * @internal
     *
     * @param  list<string>  $classes  classes and namespaces
     * @param  list<string>  $functions
     * @param  list<string>  $services  what the container is asked for by a text
     * @param  list<string>  $nodes
     * @param  string|null  $comments  a regular expression
     *
     * @throws InvalidArgumentException when `nodes` names no node, or `comments` is not a regular expression
     */
    public function __construct(
        private Boundaries $Boundaries,
        private Places $Places,
        private string $message,
        private array $classes = [],
        private array $functions = [],
        private array $services = [],
        private array $nodes = [],
        private ?string $comments = null,
    ) {
        $comments === null || Syntax::assertPattern($comments, '`comments`');

        foreach ($nodes as $node) {
            $Boundaries->isA($node, Node::class) || throw new InvalidArgumentException("`nodes` names $node, which is not a node.");
        }
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        return array_map(fn (int $line): Finding => new Finding($line, $this->message), [
            ...array_column(array_filter($this->classes === [] ? [] : $this->names($nodes), fn (array $name): bool => $this->Places->isIn($name[0], ...$this->classes)), 1),
            ...array_map(fn (Node $Node): int => $Node->getStartLine(), new NodeFinder()->find($nodes, fn (Node $Node): bool => $this->isForbidden($Node, $Scope))),
            ...$this->comments === null ? [] : $this->comments($this->comments, $Scope),
        ]);
    }

    private function isForbidden(Node $Node, Scope $Scope): bool
    {
        return array_any($this->nodes, fn (string $node): bool => $Node instanceof $node)
            || Call::of($Node, $Scope)?->isOneOf($this->functions) === true
            || in_array($this->service($Node, $Scope), $this->services, true);
    }

    /** What a node takes from the container: `app('x')`, `$app->make('x')`, `$app->get('x')` or `$app['x']`. */
    private function service(Node $Node, Scope $Scope): ?string
    {
        $Call = Call::of($Node, $Scope);
        $key = null;

        if ($Node instanceof Expr\ArrayDimFetch && $this->isContainer($Node->var, $Scope)) {
            $key = $Node->dim;
        } elseif ($Call?->is('app', 'make', 'resolve') === true || ($Call?->is('get') === true && $Call->on instanceof Expr && $this->isContainer($Call->on, $Scope))) {
            $key = $Call->argument(0, 'abstract', 'name', 'id');
        }

        return $key instanceof String_ ? $key->value : null;
    }

    /** `$app`, `$this->app`, `app()` or `Container::getInstance()`, by name, as the type is not known here. */
    private function isContainer(Expr $Expr, Scope $Scope): bool
    {
        $name = $Expr instanceof Expr\Variable || $Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\NullsafePropertyFetch ? $Expr->name : Call::of($Expr, $Scope)?->name;

        return in_array(strtolower($name instanceof Identifier ? $name->toString() : (is_string($name) ? $name : '')), self::containers, true);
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
     * The lines whose comments match. They are read from the tokens of the file, as the tree drops some.
     *
     * @return list<int>
     */
    private function comments(string $pattern, Scope $Scope): array
    {
        $lines = [];

        foreach (PhpToken::tokenize((string) file_get_contents($Scope->getFile())) as $PhpToken) {
            if ($PhpToken->is([T_COMMENT, T_DOC_COMMENT]) && preg_match_all($pattern, $PhpToken->text, $matches, PREG_OFFSET_CAPTURE) > 0) {
                array_push($lines, ...array_map(fn (array $match): int => $PhpToken->line + substr_count($PhpToken->text, "\n", 0, $match[1]), $matches[0]));
            }
        }

        return $lines;
    }
}
