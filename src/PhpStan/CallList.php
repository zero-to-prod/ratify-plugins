<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use Composer\Autoload\ClassLoader;
use InvalidArgumentException;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;

/**
 * The calls that a rule is about, in the one form that `calls` has everywhere:
 *
 * ```
 * [
 *     'validator',                                   // a function
 *     'inertia' => 1,                                // a function, and the position of its argument
 *     Log::class => ['*' => 1, '!debug'],            // methods of a class, interface or trait
 *     'Shop\Http\Requests' => ['from', '__construct'], // methods of any class in a place
 * ]
 * ```
 *
 * `*` is every method but `new`, which is `__construct`, and `with*` each that begins so. A method that is named when the code runs is
 * `{dynamic}`, which `*` lists. `!name` takes one out, whichever key lists it. The key `*` is any class.
 *
 * A position is that of an argument. `'values'` is what an array that is written first holds, as in `session([key => value])`, and
 * `[1, 'values']` is that, or the argument at 1, as in `put($key, $value)`. Without a position it is any argument.
 */
final class CallList
{
    /** The name of a method that is only known when the code runs. */
    public const string dynamic = '{dynamic}';

    /** @var array<string, array{position: mixed}> the first function of the calls for each name in lowercase */
    private array $functions = [];

    /**
     * @var list<array{
     *     key: string,
     *     basename: string,
     *     allowed: list<array{pattern: string, star: bool, position: mixed}>,
     *     excluded: list<string>
     * }>
     */
    private array $methods = [];

    /** @var array<string, array{type: ObjectType, reflection: ClassReflection|null}> */
    private array $keys = [];

    /** @var array<string, ObjectType> */
    private array $classTypes = [];

    /** @var array<string, array<string, bool>> whether the key is of the class, by the class and then the key */
    private array $superTypes = [];

    /** @var array<string, bool> */
    private array $traitUses = [];

    /** @param  array<int|string, mixed>  $calls */
    public function __construct(private readonly Places $Places, private readonly array $calls)
    {
        foreach ($calls as $key => $value) {
            if (is_int($key)) {
                if (is_string($value)) {
                    $this->functions[strtolower($value)] ??= ['position' => null];
                }

                continue;
            }

            if (is_array($value)) {
                $this->methods[] = self::described($key, $value);

                continue;
            }

            $this->functions[strtolower($key)] ??= ['position' => $value];
        }
    }

    /**
     * @param  array<int|string, mixed>  $methods
     * @return array{
     *     key: string,
     *     basename: string,
     *     allowed: list<array{pattern: string, star: bool, position: mixed}>,
     *     excluded: list<string>
     * }
     */
    private static function described(string $key, array $methods): array
    {
        $names = [];

        foreach ($methods as $name => $value) {
            if (! is_int($name)) {
                $names[$name] = $value;
            } elseif (is_string($value)) {
                $names[$value] = null;
            }
        }

        $allowed = [];
        $excluded = [];

        // A name such as `123` is a key as an int.
        foreach (array_keys($names) as $name) {
            $name = (string) $name;

            if (str_starts_with($name, '!')) {
                $excluded[] = strtolower(substr($name, 1));
            } else {
                $allowed[] = ['pattern' => strtolower($name), 'star' => $name === '*', 'position' => $names[$name]];
            }
        }

        return ['key' => $key, 'basename' => Syntax::basename($key), 'allowed' => $allowed, 'excluded' => $excluded];
    }

    /**
     * Refuses a key that would match nothing without a word. A place of the project is ratify's to check.
     *
     * @param  list<string>  $mayMatchNothing
     *
     * @throws InvalidArgumentException
     */
    public function assertExist(ReflectionProvider $ReflectionProvider, array $mayMatchNothing = []): void
    {
        foreach (self::classes($this->calls) as $class) {
            $class === '*' || $ReflectionProvider->hasClass($class) || $this->Places->isOfProject($class) || in_array($class, $mayMatchNothing, true)
                || throw new InvalidArgumentException("`calls` has $class, which is no class, trait or place of the project, so nothing would match it. Name it in mayMatchNothing if it may be missing.");
        }
    }

    /**
     * Refuses a list without a call, for a rule that would then report nothing. One that only takes calls out has none.
     *
     * @param  array<int|string, mixed>  $calls
     *
     * @throws InvalidArgumentException
     */
    public static function assertLists(array $calls, string $rule): void
    {
        $isName = fn (mixed $value, int|string $key): bool => ! str_starts_with(is_int($key) && is_string($value) ? $value : (string) $key, '!');

        array_any($calls, fn (mixed $value, int|string $key): bool => is_string($key) && is_array($value) ? array_any($value, $isName) : $isName($value, $key))
            || throw new InvalidArgumentException("The `calls` of $rule have no call, so it would report nothing.");
    }

    /**
     * The keys that are places, or are not there, for ratify to say which of them have nothing. Without the names of one segment, such as
     * the alias of a facade, which only PHPStan knows.
     *
     * @param  array<int|string, mixed>  $calls
     * @param  list<\BackedEnum|string>  $mayMatchNothing
     * @return list<string>
     */
    public static function places(array $calls, array $mayMatchNothing = []): array
    {
        return array_values(array_filter(
            self::classes($calls),
            fn (string $class): bool => str_contains($class, '\\') && ! in_array($class, $mayMatchNothing, true) && ! self::isDeclared($class),
        ));
    }

    /**
     * Whether it is a class, interface, trait or enum. It is not loaded, as a definition is read where what it names may not be
     * installed.
     */
    private static function isDeclared(string $class): bool
    {
        return class_exists($class, false) || interface_exists($class, false) || trait_exists($class, false)
            || array_any(ClassLoader::getRegisteredLoaders(), fn (ClassLoader $ClassLoader): bool => $ClassLoader->findFile($class) !== false);
    }

    public function match(Call $Call): ?Matched
    {
        return $Call->on === null ? $this->matchFunction($Call) : $this->matchMethod($Call);
    }

    private function matchFunction(Call $Call): ?Matched
    {
        $name = $Call->name;
        $entry = $name === null ? null : ($this->functions[strtolower($name)] ?? null);

        return $entry === null ? null : new Matched("$name()", self::position($entry['position']));
    }

    private function matchMethod(Call $Call): ?Matched
    {
        if ($this->methods === []) {
            return null;
        }

        $method = $Call->name ?? self::dynamic;
        $methodLower = strtolower($method);
        $isNew = $Call->Node instanceof New_;
        $candidates = [];

        foreach ($this->methods as $entry) {
            $excluded = array_any($entry['excluded'], fn (string $pattern): bool => fnmatch($pattern, $methodLower));

            if ($excluded) {
                $candidates[] = ['entry' => $entry, 'excluded' => true, 'position' => null];

                continue;
            }

            // Making a thing is not yet using it, so `*` leaves `new` out.
            $found = array_find($entry['allowed'], fn (array $allowed): bool => (! $allowed['star'] || ! $isNew) && fnmatch($allowed['pattern'], $methodLower));

            if ($found !== null) {
                $candidates[] = ['entry' => $entry, 'excluded' => false, 'position' => $found['position']];
            }
        }

        if ($candidates === []) {
            return null;
        }

        $Type = $Call->Type();
        $Reflections = $Type?->getObjectClassReflections() ?? [];
        $classes = $Type?->getObjectClassNames() ?? [];
        $isName = $Call->on instanceof Name;
        $Matched = null;

        foreach ($candidates as $candidate) {
            $class = array_find($classes, fn (string $class): bool => $this->isOf($class, $candidate['entry'], $Reflections, $isName));

            if ($class === null) {
                continue;
            }

            if ($candidate['excluded']) {
                return null;
            }

            $Matched ??= new Matched($isNew ? "new $class" : "$class::$method()", self::position($candidate['position']));
        }

        return $Matched;
    }

    /**
     * @return int|'values'|array{int, 'values'}|null
     *
     * @throws InvalidArgumentException when it is none, which would check nothing without a word
     */
    private static function position(mixed $value): int|string|array|null
    {
        if ($value === null || is_int($value) || $value === 'values') {
            return $value;
        }

        if (is_array($value) && array_keys($value) === [0, 1] && is_int($value[0]) && $value[1] === 'values') {
            return [$value[0], 'values'];
        }

        throw new InvalidArgumentException('`calls` has '.var_export($value, true)." where a position is: a number, 'values', [number, 'values'] or null.");
    }

    /**
     * @param  array{
     *     key: string,
     *     basename: string,
     *     allowed: list<array{pattern: string, star: bool, position: mixed}>,
     *     excluded: list<string>
     * }  $entry
     * @param  list<ClassReflection>  $Reflections  those of the type that the call is made on
     */
    private function isOf(string $class, array $entry, array $Reflections, bool $isName): bool
    {
        $key = $entry['key'];

        if ($key === '*') {
            return true;
        }

        // A facade is also known by its global alias.
        if ($isName && ($class === $key || $class === $entry['basename'])) {
            return true;
        }

        if (! isset($this->keys[$key])) {
            $Key = new ObjectType($key);
            $this->keys[$key] = ['type' => $Key, 'reflection' => $Key->getClassReflection()];
        }

        $Key = $this->keys[$key]['type'];
        $KeyReflection = $this->keys[$key]['reflection'];

        if ($KeyReflection === null) {
            return $this->Places->isIn($class, $key);
        }

        if ($KeyReflection->isTrait()) {
            $trait = $KeyReflection->getName();

            foreach ($Reflections as $ClassReflection) {
                if ($ClassReflection->getName() === $class && $this->hasTraitUse($ClassReflection, $trait)) {
                    return true;
                }
            }

            return false;
        }

        return $this->superTypes[$class][$key] ??= $Key->isSuperTypeOf($this->classTypes[$class] ??= new ObjectType($class))->yes();
    }

    private function hasTraitUse(ClassReflection $ClassReflection, string $trait): bool
    {
        return $this->traitUses[$ClassReflection->getName()."\0".$trait] ??= $ClassReflection->hasTraitUse($trait);
    }

    /**
     * @param  array<int|string, mixed>  $calls
     * @return list<string> the keys that name a class, trait or place
     */
    private static function classes(array $calls): array
    {
        return array_values(array_filter(array_keys(array_filter($calls, is_array(...))), is_string(...)));
    }
}
