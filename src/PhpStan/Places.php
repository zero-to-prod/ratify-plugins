<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use InvalidArgumentException;
use PHPStan\Reflection\ClassReflection;
use Zerotoprod\Ratify\Ratify;

/**
 * Tells what is where, by patterns. Each is one of three:
 *
 * - `actions`: a layer, by its name in lower case.
 * - `Acme\Actions`: a namespace and all below it, or one class.
 * - `routes/` or `src/One.php`: a folder and all below it, or one file, from the root. It has a `/` or ends with `.php`. One that begins with `/` is whole.
 *
 * In all of them `*` and `<Name>` are one segment, or part of one, and `**` is one or more. A namespace or class without `**` is matched
 * as ratify matches it, without case.
 */
final readonly class Places
{
    /** @var array<string, list<string>> the same patterns as regular expressions */
    private array $expressions;

    /** @param  array<string, list<string>>  $layers  the patterns of each layer. One without any is not in the project */
    public function __construct(private array $layers = [], public string $root = '')
    {
        $this->expressions = array_map(fn (array $patterns): array => array_map($this->folder(...), $patterns), $layers);
    }

    /** Whether the project has said where the layer is. A rule that depends on one it has not is off. */
    public function has(string $layer): bool
    {
        return $this->expressionsOf($layer) !== [];
    }

    /** @param  list<string>|ClassReflection|string|null  $names  one name of the place, or all */
    public function isIn(array|ClassReflection|string|null $names, string ...$patterns): bool
    {
        $names = $names instanceof ClassReflection ? [$names->getName()] : (array) $names;

        return array_any($patterns, fn (string $pattern): bool => self::isName($pattern)
            ? array_any($names, fn (string $name): bool => Ratify::nameMatches($pattern, $name))
            : array_any(
                $this->expressionsOf($pattern),
                fn (string $expression): bool => array_any($names, fn (string $name): bool => preg_match($expression, $name) === 1),
            ));
    }

    /** @return array<string, string> what the `<Name>`s of the layer's pattern stand for in the class */
    public function captured(string $class, string $layer): array
    {
        foreach ($this->expressionsOf($layer) as $expression) {
            if (preg_match($expression, $class, $matches) === 1) {
                return array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY);
            }
        }

        return [];
    }

    /** @return list<string> the patterns of a layer as configured, or a pattern itself */
    public function patternsOf(string $pattern): array
    {
        return self::isLayer($pattern) ? $this->layers[$pattern] ?? [] : [trim($pattern, '\\')];
    }

    /** The layers as configured, for a message: `Acme\Read or Acme\Write`. A pattern or class is named as it is. */
    public function describe(string ...$layers): string
    {
        return implode(' or ', array_merge([], ...array_map($this->patternsOf(...), array_values($layers))));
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

    /** A pattern as a regular expression that a whole name matches, and nothing below it. */
    public static function exactly(string $pattern): string
    {
        return '~^'.self::segments(trim($pattern, '\\'), '\\\\').'$~D';
    }

    private function folder(string $pattern): string
    {
        return self::isPath($pattern)
            ? '~^'.self::segments(rtrim($this->whole($pattern), '/'), '/').'(?:/|$)~D'
            : '~^'.self::segments(trim($pattern, '\\'), '\\\\').'(?:\\\\|$)~D';
    }

    /** A name used again is the same text again. */
    private static function segments(string $pattern, string $separator): string
    {
        $seen = [];

        return (string) preg_replace_callback('/\*\*|\*|<(\w+)>|[^*<]+/', function (array $match) use (&$seen, $separator): string {
            if ($match[0] === '**') {
                return "[^$separator]+(?:{$separator}[^$separator]+)*";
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

    public static function isLayer(string $pattern): bool
    {
        return preg_match('/^[a-z]\w*$/', $pattern) === 1;
    }

    private static function isPath(string $pattern): bool
    {
        return str_contains($pattern, '/') || str_ends_with($pattern, '.php');
    }

    /** A namespace or class, which ratify matches. `**` is not one that it knows. */
    private static function isName(string $pattern): bool
    {
        return ! self::isLayer($pattern) && ! self::isPath($pattern) && ! str_contains($pattern, '**');
    }

    private function whole(string $path): string
    {
        return str_starts_with($path, '/') ? $path : "$this->root/$path";
    }

    /** @return list<string> */
    private function expressionsOf(string $pattern): array
    {
        if (! self::isLayer($pattern)) {
            return [$this->folder($pattern)];
        }

        return $this->expressions[$pattern] ?? throw new InvalidArgumentException("No layer is named $pattern.");
    }
}
