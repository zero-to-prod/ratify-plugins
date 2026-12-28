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
final readonly class CallList
{
    /** The name of a method that is only known when the code runs. */
    public const string dynamic = '{dynamic}';

    /** @param  array<int|string, mixed>  $calls */
    public function __construct(private Places $Places, private array $calls) {}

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
        foreach ($this->calls as $key => $value) {
            $isListed = is_int($key) ? is_string($value) && $Call->is($value) : ! is_array($value) && $Call->is($key);

            if ($isListed) {
                return new Matched("$Call->name()", is_int($key) ? null : self::position($value));
            }
        }

        return null;
    }

    private function matchMethod(Call $Call): ?Matched
    {
        $method = $Call->name ?? self::dynamic;
        $Matched = null;
        $Reflections = $Call->Type()?->getObjectClassReflections() ?? [];
        $classes = $Call->classes();

        foreach ($this->calls as $key => $methods) {
            if (! is_string($key) || ! is_array($methods)) {
                continue;
            }

            $class = array_find($classes, fn (string $class): bool => $this->isOf($class, $key, $Reflections, $Call));

            if ($class === null) {
                continue;
            }

            $names = [];

            foreach ($methods as $name => $value) {
                if (! is_int($name)) {
                    $names[$name] = $value;
                } elseif (is_string($value)) {
                    $names[$value] = null;
                }
            }

            // A name such as `123` is a key as an int.
            $listed = array_map(strval(...), array_keys($names));

            if (Call::excludes($listed, $method)) {
                return null;
            }

            // Making a thing is not yet using it, so `*` leaves `new` out.
            $found = array_find($listed, fn (string $name): bool => ! str_starts_with($name, '!') && ! ($name === '*' && $Call->Node instanceof New_) && Call::lists([$name], $method));

            if ($found !== null) {
                $Matched ??= new Matched($Call->Node instanceof New_ ? "new $class" : "$class::$method()", self::position($names[$found]));
            }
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

    /** @param  list<ClassReflection>  $Reflections  those of the type that the call is made on */
    private function isOf(string $class, string $key, array $Reflections, Call $Call): bool
    {
        if ($key === '*') {
            return true;
        }

        // A facade is also known by its global alias.
        if ($Call->on instanceof Name && Syntax::isFacade($class, $key)) {
            return true;
        }

        $Key = new ObjectType($key);
        $KeyReflection = $Key->getClassReflection();

        if ($KeyReflection === null) {
            return $this->Places->isIn($class, $key);
        }

        if ($KeyReflection->isTrait()) {
            return array_any($Reflections, fn (ClassReflection $ClassReflection): bool => $ClassReflection->getName() === $class && $ClassReflection->hasTraitUse($KeyReflection->getName()));
        }

        return $Key->isSuperTypeOf(new ObjectType($class))->yes();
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
