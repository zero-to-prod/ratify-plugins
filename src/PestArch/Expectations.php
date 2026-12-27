<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Closure;
use InvalidArgumentException;
use ReflectionMethod;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations as Expected;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Ratify;

/**
 * What a rule expects, in the terms of Pest's arch tests.
 *
 * @internal
 */
final readonly class Expectations
{
    /** How Pest asks whether something is of a kind. */
    private const array kinds = ['class' => 'toBeClasses', 'enum' => 'toBeEnums', 'trait' => 'toBeTraits', 'interface' => 'toBeInterfaces'];

    /** @param  list<string>  $classes  every class of the project */
    public function __construct(private Ratify $Ratify, private array $classes) {}

    public static function translates(Expectation $Expectation): bool
    {
        return isset(self::translations()[$Expectation::class]);
    }

    /**
     * Holds the classes to it, in the test that is running.
     *
     * @param  list<string>  $classes
     */
    public function check(Expectation $Expectation, array $classes): void
    {
        $translation = self::translations()[$Expectation::class] ?? throw new InvalidArgumentException('Pest does not check '.$Expectation::class.'.');

        // A folder may use only what is named, and Pest would let it use itself when it is given whole.
        $isAlone = $Expectation instanceof Expected\MayUse || $Expectation instanceof Expected\UsedOnlyBy;

        // An arch expectation is checked when it is dropped, so what a translation returns is dropped here, inside the test.
        $translation($Expectation, expect($isAlone ? $classes : $this->targets($classes)), $this, $classes);
    }

    /** @return array<class-string<Expectation>, Closure> by what is expected. Each is given that, expect() of the targets, this and the classes */
    private static function translations(): array
    {
        return [
            Expected\IsKind::class => fn (Expected\IsKind $Expectation, $e) => $e->{match ($Expectation->backing) {
                'string' => 'toBeStringBackedEnums',
                'int' => 'toBeIntBackedEnums',
                default => self::kinds[$Expectation->value->value],
            }}(),
            Expected\IsFinal::class => fn (Expected\IsFinal $Expectation, $e) => $e->classes()->toBeFinal(),
            Expected\IsReadonly::class => fn (Expected\IsReadonly $Expectation, $e) => $e->classes()->toBeReadonly(),
            Expected\MustExtend::class => fn (Expected\MustExtend $Expectation, $e) => $Expectation->value === null ? $e->classes()->toExtendNothing() : $e->classes()->toExtend($Expectation->value),
            Expected\MustImplement::class => fn (Expected\MustImplement $Expectation, $e) => $e->classes()->toImplement($Expectation->values),
            Expected\UsesTraits::class => fn (Expected\UsesTraits $Expectation, $e) => $e->classes()->toUseTraits($Expectation->values),
            Expected\HasAttributes::class => function (Expected\HasAttributes $Expectation, $e) {
                foreach ($Expectation->values as $class) {
                    $e->classes()->toHaveAttribute($class);
                }
            },
            Expected\LacksAttributes::class => function (Expected\LacksAttributes $Expectation, $e) {
                foreach ($Expectation->values as $class) {
                    $e->classes()->not->toHaveAttribute($class);
                }
            },
            Expected\HasSuffix::class => fn (Expected\HasSuffix $Expectation, $e) => $e->classes()->toHaveSuffix($Expectation->value),
            Expected\LacksSuffix::class => function (Expected\LacksSuffix $Expectation, $e) {
                foreach ($Expectation->values as $suffix) {
                    $e->not->toHaveSuffix($suffix);
                }
            },
            Expected\IsInvokable::class => fn (Expected\IsInvokable $Expectation, $e) => $e->classes()->toBeInvokable(),
            Expected\HasNoConstructor::class => fn (Expected\HasNoConstructor $Expectation, $e) => $e->classes()->not->toHaveConstructor(),
            Expected\HasMethods::class => fn (Expected\HasMethods $Expectation, $e) => $e->classes()->toHaveMethod($Expectation->values),
            Expected\NoPublicMethodsBesides::class => fn (Expected\NoPublicMethodsBesides $Expectation, $e) => $e->classes()->not->toHavePublicMethodsBesides($Expectation->values),
            // Not of Pest, so it reads them itself.
            Expected\Returns::class => function (Expected\Returns $Expectation, $e, self $Expectations, array $classes) {
                $offenders = [];

                foreach ($classes as $class) {
                    foreach ($Expectation->of as $method) {
                        if (! method_exists($class, $method) || ! $Expectation->is((string) new ReflectionMethod($class, $method)->getReturnType())) {
                            $offenders[] = "$class::$method";
                        }
                    }
                }

                expect($offenders)->toBeEmpty(self::listed("Return $Expectation->value.", $offenders));
            },
            Expected\MayUse::class => fn (Expected\MayUse $Expectation, $e, self $Expectations) => $e->toOnlyUse($Expectations->names($Expectation->values)),
            Expected\MayNotUse::class => fn (Expected\MayNotUse $Expectation, $e, self $Expectations) => $e->not->toUse($Expectations->names($Expectation->values)),
            Expected\UsedOnlyBy::class => fn (Expected\UsedOnlyBy $Expectation, $e, self $Expectations) => $e->toOnlyBeUsedIn($Expectations->names($Expectation->values)),
            Expected\MayNotBeKind::class => function (Expected\MayNotBeKind $Expectation, $e) {
                foreach ($Expectation->values as $Kind) {
                    $e->not->{self::kinds[$Kind->value]}();
                }
            },
            Expected\MayNotExtend::class => function (Expected\MayNotExtend $Expectation, $e) {
                foreach ($Expectation->values as $class) {
                    $e->not->toExtend($class);
                }
            },
            Expected\MayNotImplement::class => function (Expected\MayNotImplement $Expectation, $e) {
                foreach ($Expectation->values as $interface) {
                    $e->not->toImplement($interface);
                }
            },
        ];
    }

    /**
     * The classes, with a folder of which all is held given as one. Pest is much faster so.
     *
     * @param  list<string>  $classes
     * @return list<string>
     */
    private function targets(array $classes): array
    {
        $all = array_count_values(array_merge([], ...array_map(self::foldersAbove(...), $this->classes)));
        $held = array_count_values(array_merge([], ...array_map(self::foldersAbove(...), $classes)));

        return array_values(array_unique(array_map(function (string $class) use ($all, $held): string {
            // Above the namespaces of the project, Pest finds nothing, and passes.
            $whole = array_find(self::foldersAbove($class), fn (string $folder): bool => $this->isOfProject("$folder\\") && $held[$folder] === ($all[$folder] ?? 0));

            return $whole === null ? $class : "$whole\\";
        }, $classes)));
    }

    /** @return list<string> the namespaces that a class is in, the outermost first */
    private static function foldersAbove(string $class): array
    {
        $segments = explode('\\', $class);

        return count($segments) < 2 ? [] : array_map(fn (int $depth): string => implode('\\', array_slice($segments, 0, $depth)), range(1, count($segments) - 1));
    }

    private function isOfProject(string $name): bool
    {
        return array_any(array_keys($this->Ratify->Source->roots), fn (string $namespace): bool => str_starts_with($name, "$namespace\\"));
    }

    /**
     * Names as Pest needs them. It matches by prefix, so a folder ends with `\`, and a `*` stands for the classes it matches.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private function names(array $names): array
    {
        $pestNames = [];

        foreach ($names as $name) {
            if (! $this->isOfProject($name)) {
                $pestNames[] = $name;
            } elseif (str_contains($name, '*')) {
                array_push($pestNames, ...$this->matching($name));
            } else {
                $isFolder = ! in_array($name, $this->classes, true) && array_any($this->classes, fn (string $class): bool => str_starts_with($class, "$name\\"));
                $pestNames[] = $isFolder ? "$name\\" : $name;
            }
        }

        return $pestNames;
    }

    /** @return list<string> the classes that a name with a `*` means, which includes those below it */
    private function matching(string $name): array
    {
        return array_values(array_filter($this->classes, fn (string $class): bool => Ratify::names($name, $class)));
    }

    /**
     * Pest prints what is wrong, and not what it was found in.
     *
     * @param  array<string>  $offenders
     */
    public static function listed(string $why, array $offenders): string
    {
        return implode("\n- ", [$why, ...array_values($offenders)]);
    }
}
