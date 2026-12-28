<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use InvalidArgumentException;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Type;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\Ratify\Selectors\Extending;
use Zerotoprod\Ratify\Selectors\HavingAttribute;
use Zerotoprod\Ratify\Selectors\HoldsSelectors;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\Ratify\Selectors\UsingTrait;
use Zerotoprod\Ratify\Subject;

/** A selector as a rule asks it: of a class, a type, or the code that is being read. */
final class ClassMatcher
{
    /** @var array<string, bool> */
    private array $matched = [];

    /** The selectors of ratify whose names are classes, and not namespaces. */
    private const array ofClasses = [Named::class, Extending::class, Implementing::class, UsingTrait::class, HavingAttribute::class];

    /** @throws InvalidArgumentException when the selector names a class from outside the project that is not there */
    public function __construct(private readonly ReflectionProvider $ReflectionProvider, private readonly Places $Places, private readonly Selector $Selector)
    {
        $this->assertExist($Selector);
    }

    /** One of the project is ratify's to report. A misspelled one from elsewhere would select nothing, or all under a Not. */
    private function assertExist(Selector $Selector): void
    {
        if ($Selector instanceof HoldsSelectors) {
            array_map($this->assertExist(...), $Selector->selectors());

            return;
        }

        if (! in_array($Selector::class, self::ofClasses, true)) {
            return;
        }

        $names = array_values((array) $Selector->jsonSerialize())[0];

        foreach (array_filter(is_array($names) ? $names : [], is_string(...)) as $name) {
            strpbrk($name, '*<') !== false || $this->Places->isOfProject($name) || $this->ReflectionProvider->hasClass($name)
                || throw new InvalidArgumentException("A selector names $name, which does not exist.");
        }
    }

    public function matches(string $class): bool
    {
        return $this->matched[$class] ??= $this->ReflectionProvider->hasClass($class) && $this->Selector->match($this->subject($this->ReflectionProvider->getClass($class))) !== null;
    }

    /** Whether it is an object, and each class that it may be matches. */
    public function matchesType(Type $Type): bool
    {
        $classes = $Type->getObjectClassNames();

        return $classes !== [] && array_all($classes, $this->matches(...));
    }

    /** Whether the code is in such a class. Code without a named class counts as one of its namespace. */
    public function holds(Scope $Scope): bool
    {
        $ClassReflection = $Scope->getClassReflection();

        if ($ClassReflection !== null && ! $ClassReflection->isAnonymous()) {
            return $this->matches($ClassReflection->getName());
        }

        $namespace = (string) $Scope->getNamespace();

        return $namespace !== '' && $this->Selector->match(new Subject($this->fromRoot($Scope->getFile()), "$namespace\\__code__", parents: [], interfaces: [], traits: [], attributes: [], unresolved: [])) !== null;
    }

    private function subject(ClassReflection $ClassReflection): Subject
    {
        $names = fn (array $Reflections): array => array_values(array_map(fn (ClassReflection $Reflection): string => $Reflection->getName(), $Reflections));
        $parents = $ClassReflection->getParents();

        return new Subject(
            $this->fromRoot((string) $ClassReflection->getFileName()),
            $ClassReflection->getName(),
            match (true) {
                $ClassReflection->isEnum() => Kind::Enum,
                $ClassReflection->isInterface() => Kind::Interface_,
                $ClassReflection->isTrait() => Kind::Trait_,
                default => Kind::Class_,
            },
            parents: $names($parents),
            interfaces: $names($ClassReflection->getInterfaces()),
            traits: array_values(array_unique(array_merge($names($ClassReflection->getTraits(true)), ...array_map(fn (ClassReflection $Parent): array => $names($Parent->getTraits(true)), $parents)))),
            attributes: array_map(fn ($Attribute): string => $Attribute->getName(), $ClassReflection->getNativeReflection()->getAttributes()),
            unresolved: [],
        );
    }

    private function fromRoot(string $file): string
    {
        $root = "{$this->Places->root}/";

        return str_starts_with($file, $root) ? substr($file, strlen($root)) : $file;
    }
}
