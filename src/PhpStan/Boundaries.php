<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use InvalidArgumentException;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use ReflectionProperty;
use SensitiveParameterValue;

/** The kinds of classes the rules tell apart. */
final readonly class Boundaries
{
    /** @var list<string> */
    private array $clients;

    /**
     * @param  array{dataModel?: list<string>, client?: list<string>, adapters?: list<string>, http?: list<string>, persistence?: list<string>}  $classes
     *
     * @throws InvalidArgumentException when a configured class does not exist
     */
    public function __construct(
        private ReflectionProvider $ReflectionProvider,
        private Places $Places = new Places,
        private array $classes = [],
    ) {
        $this->clients = array_map(Places::exactly(...), $classes['client'] ?? []);

        foreach (array_merge([], ...array_values(array_diff_key($classes, ['client' => 1]))) as $class) {
            if (! $ReflectionProvider->hasClass($class)) {
                throw new InvalidArgumentException("A class role names $class, which does not exist.");
            }
        }

        foreach (($classes['client'] ?? []) === [] ? [] : $Places->patternsOf('calls') as $calls) {
            if (! array_any($classes['client'] ?? [], fn (string $client): bool => self::completes($calls, $client))) {
                throw new InvalidArgumentException("The class role client has no client for the calls in $calls. Its <Name>s must all be in that pattern, and it may not have a *.");
            }
        }
    }

    /** Whether the names of the calls say which client is meant. If not, clientsOf() would find none, and the rule would be silent. */
    private static function completes(string $calls, string $client): bool
    {
        preg_match_all('/<\w+>/', $client, $names);

        return ! str_contains($client, '*') && array_all($names[0], fn (string $name): bool => str_contains($calls, $name));
    }

    public function isA(string $class, string $parent): bool
    {
        return $this->ReflectionProvider->hasClass($class)
            && ($this->ReflectionProvider->getClass($class)->getName() === $parent || $this->ReflectionProvider->getClass($class)->is($parent));
    }

    /** @param  list<string>  $parents */
    public function isAny(string $class, array $parents): bool
    {
        return array_any($parents, fn (string $parent): bool => $this->isA($class, $parent));
    }

    public function isAdapter(string $class): bool
    {
        return $this->isService($class) || $this->isPersistence($class) || $this->Places->isIn($class, 'calls') || $this->isClient($class);
    }

    public function isService(string $class): bool
    {
        return $this->isAny($class, $this->classes['adapters'] ?? []);
    }

    public function isPersistence(string $class): bool
    {
        return $this->isAny($class, $this->classes['persistence'] ?? []);
    }

    /** The facade is also known by its global alias, which may not be registered yet. */
    public function isHttp(string $class): bool
    {
        $http = $this->classes['http'] ?? [];

        return $this->isAny($class, $http) || array_any($http, fn (string $name): bool => Syntax::isFacade($class, $name));
    }

    public function isClient(string $class): bool
    {
        return array_any($this->clients, fn (string $expression): bool => preg_match($expression, $class) === 1);
    }

    /** @return list<string> the clients of the system a call belongs to, one for each pattern its names complete */
    public function clientsOf(string $call): array
    {
        $names = $this->Places->captured($call, 'calls');
        $clients = array_map(
            fn (string $pattern): string => strtr($pattern, array_combine(array_map(fn (string $name): string => "<$name>", array_keys($names)), $names)),
            $this->classes['client'] ?? [],
        );

        return array_values(array_filter($clients, fn (string $client): bool => strpbrk($client, '<*') === false));
    }

    public function isNoun(?ClassReflection $ClassReflection): bool
    {
        return $ClassReflection !== null && array_any(
            $this->classes['dataModel'] ?? [],
            fn (string $class): bool => $ClassReflection->hasTraitUse($class) || (! $ClassReflection->isTrait() && $this->isA($ClassReflection->getName(), $class)),
        );
    }

    /** Whether it is a trait or base class of DataModels, rather than one of them. */
    public function makesNouns(string $class): bool
    {
        return in_array($class, $this->classes['dataModel'] ?? [], true);
    }

    public function isNounClass(string $class): bool
    {
        return $this->ReflectionProvider->hasClass($class) && $this->isNoun($this->ReflectionProvider->getClass($class));
    }

    /**
     * Whether a query or call may take the type: a scalar, a DataModel, a value, an enum or one of the classes, or null as well.
     *
     * @param  list<string>  $classes
     * @param  bool  $arrays  whether an array of them will do
     */
    public function isInput(Type $Type, array $classes = [], bool $arrays = false): bool
    {
        $Type = TypeCombinator::removeNull($Type);

        if ($Type->isScalar()->yes()) {
            return true;
        }

        if ($Type->isArray()->yes()) {
            return $arrays && $this->isInput($Type->getIterableValueType(), $classes, $arrays);
        }

        $names = $Type->getObjectClassNames();

        return $names !== [] && array_all($names, fn (string $class): bool => $this->isNounClass($class)
            || $this->Places->isIn($class, 'values')
            || $this->isAny($class, $classes)
            || ($this->ReflectionProvider->hasClass($class) && $this->ReflectionProvider->getClass($class)->isEnum()));
    }

    /** Whether the project has said what a DataModel is. */
    public function knowsNouns(): bool
    {
        return ($this->classes['dataModel'] ?? []) !== [];
    }

    public function isSensitive(string $class): bool
    {
        return $this->ReflectionProvider->hasClass($class)
            && $this->Places->isIn($class, 'values')
            && array_any(
                $this->ReflectionProvider->getClass($class)->getNativeReflection()->getProperties(),
                fn (ReflectionProperty $ReflectionProperty): bool => ltrim((string) $ReflectionProperty->getType(), '?') === SensitiveParameterValue::class,
            );
    }
}
