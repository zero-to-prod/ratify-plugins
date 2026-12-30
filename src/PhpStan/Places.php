<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use InvalidArgumentException;
use Zerotoprod\Ratify\Ratify;

/**
 * Tells what is where, by patterns. Each is one of two:
 *
 * - `Acme\Actions`: a namespace and all below it, or one class.
 * - `routes/` or `src/One.php`: a folder and all below it, or one file, from the root. It has a `/` or ends with `.php`. One that begins with `/` is whole.
 *
 * In both `*` and `<Name>` are one segment, or part of one, and `**` is refused. A namespace or class is matched as ratify matches it,
 * without case.
 */
final class Places
{
    /** What to say to one who writes `**`. */
    public const string anyDepth = '`**` is refused. Write a name for each depth that you mean, with a `*` for each part.';

    /** @var list<string> */
    private array $project = [];

    /** @var array<string, array<string, bool>> whether the name is in the place, by the place and then the name */
    private array $matches = [];

    /** @var array<string, bool> */
    private array $ofProject = [];

    /** @var array<string, string> */
    private array $expressions = [];

    /** @param  list<string>  $namespaces  those of the project */
    public function __construct(public readonly string $root = '', array $namespaces = [])
    {
        foreach ($namespaces as $namespace) {
            $this->project[] = strtolower($namespace.'\\');
        }
    }

    /** @param  list<string>|string|null  $names  one name of the place, or all */
    public function isIn(array|string|null $names, string ...$patterns): bool
    {
        $names = (array) $names;

        return array_any($patterns, function (string $pattern) use ($names): bool {
            // Ratify would take `**` for `*` without a word.
            if (! self::isPath($pattern) && ! str_contains($pattern, '**')) {
                return array_any($names, fn (string $name): bool => $this->matches[$pattern][$name] ??= Ratify::nameMatches($pattern, $name));
            }

            $expression = $this->expressions[$pattern] ??= $this->expression($pattern);

            return array_any($names, fn (string $name): bool => $this->matches[$pattern][$name] ??= preg_match($expression, $name) === 1);
        });
    }

    /** Whether the name is in a namespace of the project, where what is not there is reported by ratify. */
    public function isOfProject(string $name): bool
    {
        $normalized = strtolower(ltrim($name, '\\').'\\');

        return $this->ofProject[$name] ??= array_any($this->project, fn (string $prefix): bool => str_starts_with($normalized, $prefix));
    }

    /**
     * Refuses a path that is not there, which would otherwise match nothing without a word.
     *
     * @param  list<string>  $patterns
     *
     * @throws InvalidArgumentException
     */
    public function assertExist(array $patterns): void
    {
        foreach (array_filter($patterns, self::isPath(...)) as $path) {
            (glob($this->whole($path)) ?: []) !== [] || throw new InvalidArgumentException("A rule names $path, which does not exist.");
        }
    }

    private function expression(string $pattern): string
    {
        return self::isPath($pattern)
            ? '~^'.self::segments(rtrim($this->whole($pattern), '/'), '/').'(?:/|$)~D'
            : '~^'.self::segments(trim($pattern, '\\'), '\\\\').'(?:\\\\|$)~D';
    }

    /** A name used again is the same text again. */
    private static function segments(string $pattern, string $separator): string
    {
        $seen = [];

        return (string) preg_replace_callback('/\*\*|\*|<(\w+)>|[^*<]+/', function (array $match) use (&$seen, $pattern, $separator): string {
            if ($match[0] === '**') {
                throw new InvalidArgumentException("A place has $pattern. ".self::anyDepth);
            }

            if ($match[0] === '*') {
                return "[^$separator]*";
            }

            if (! isset($match[1])) {
                return preg_quote($match[0], '~');
            }

            if (in_array($match[1], $seen, true)) {
                return "\\k<{$match[1]}>";
            }

            $seen[] = $match[1];

            return "(?<{$match[1]}>[^$separator]+)";
        }, $pattern);
    }

    private static function isPath(string $pattern): bool
    {
        return str_contains($pattern, '/') || str_ends_with($pattern, '.php');
    }

    private function whole(string $path): string
    {
        return str_starts_with($path, '/') ? $path : "$this->root/$path";
    }
}
