<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Closure;
use InvalidArgumentException;
use ReflectionMethod;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations as Expected;
use Zerotoprod\Ratify\Shape;
use Zerotoprod\Ratify\Shapes;

/**
 * What a rule expects, in the terms of Pest's arch tests.
 *
 * @phpstan-import-type Options from Shape
 *
 * @internal
 */
final readonly class Expectations
{
    public function __construct(private Shapes $Shapes) {}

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

        // An arch expectation is checked when it is dropped, so what a translation returns is dropped here, inside the test.
        $translation($Expectation, expect($this->targets($classes)), $this, $classes);
    }

    /** @return array<class-string<Expectation>, Closure> by what is expected. Each is given that, expect() of the targets, this and the classes */
    private static function translations(): array
    {
        return [
            Expected\IsKind::class => fn (Expected\IsKind $Expectation, $e) => $e->{['class' => 'toBeClasses', 'enum' => 'toBeEnums', 'string enum' => 'toBeStringBackedEnums', 'trait' => 'toBeTraits', 'interface' => 'toBeInterfaces'][$Expectation->kind]}(),
            Expected\IsFinal::class => fn (Expected\IsFinal $Expectation, $e) => $e->classes()->toBeFinal(),
            Expected\IsReadonly::class => fn (Expected\IsReadonly $Expectation, $e) => $e->classes()->toBeReadonly(),
            Expected\ExtendsNothing::class => fn (Expected\ExtendsNothing $Expectation, $e) => $e->classes()->toExtendNothing(),
            Expected\Extending::class => fn (Expected\Extending $Expectation, $e) => $e->classes()->toExtend($Expectation->class),
            Expected\Implementing::class => fn (Expected\Implementing $Expectation, $e) => $e->classes()->toImplement($Expectation->class),
            Expected\UsesTraits::class => fn (Expected\UsesTraits $Expectation, $e) => $e->classes()->toUseTraits($Expectation->classes),
            Expected\HasAttributes::class => function (Expected\HasAttributes $Expectation, $e) {
                foreach ($Expectation->classes as $class) {
                    $e->classes()->toHaveAttribute($class);
                }
            },
            Expected\LacksAttributes::class => function (Expected\LacksAttributes $Expectation, $e) {
                foreach ($Expectation->classes as $class) {
                    $e->classes()->not->toHaveAttribute($class);
                }
            },
            Expected\HasSuffix::class => fn (Expected\HasSuffix $Expectation, $e) => $e->classes()->toHaveSuffix($Expectation->suffix),
            Expected\LacksSuffix::class => fn (Expected\LacksSuffix $Expectation, $e) => $e->classes()->not->toHaveSuffix($Expectation->suffix),
            Expected\IsInvokable::class => fn (Expected\IsInvokable $Expectation, $e) => $e->classes()->toBeInvokable(),
            Expected\HasNoConstructor::class => fn (Expected\HasNoConstructor $Expectation, $e) => $e->classes()->not->toHaveConstructor(),
            Expected\HasMethods::class => fn (Expected\HasMethods $Expectation, $e) => $e->classes()->toHaveMethod($Expectation->methods),
            Expected\NoPublicMethodsBesides::class => fn (Expected\NoPublicMethodsBesides $Expectation, $e) => $e->classes()->not->toHavePublicMethodsBesides($Expectation->methods),
            // Not of Pest, so it reads them itself.
            Expected\Returns::class => function (Expected\Returns $Expectation, $e, self $Expectations, array $classes) {
                $offenders = array_filter($classes, fn (string $class): bool => class_exists($class)
                    && (! method_exists($class, '__invoke') || (string) new ReflectionMethod($class, '__invoke')->getReturnType() !== $Expectation->type));

                expect($offenders)->toBeEmpty(self::listed("Return $Expectation->type.", $offenders));
            },
            Expected\MayUse::class => fn (Expected\MayUse $Expectation, $e, self $Expectations) => $e->toOnlyUse($Expectations->names($Expectation->names)),
            Expected\MayNotUse::class => fn (Expected\MayNotUse $Expectation, $e, self $Expectations) => $e->not->toUse($Expectations->names($Expectation->names)),
            Expected\UsedOnlyBy::class => fn (Expected\UsedOnlyBy $Expectation, $e, self $Expectations) => $e->toOnlyBeUsedIn($Expectations->names($Expectation->names)),
            Expected\MayNotBeKind::class => fn (Expected\MayNotBeKind $Expectation, $e) => $e->not->{['class' => 'toBeClasses', 'enum' => 'toBeEnums', 'trait' => 'toBeTraits', 'interface' => 'toBeInterfaces'][$Expectation->value]}(),
            Expected\MayNotHaveSuffix::class => fn (Expected\MayNotHaveSuffix $Expectation, $e) => $e->not->toHaveSuffix($Expectation->value),
            Expected\MayNotExtend::class => fn (Expected\MayNotExtend $Expectation, $e) => $e->not->toExtend($Expectation->value),
            Expected\MayNotImplement::class => fn (Expected\MayNotImplement $Expectation, $e) => $e->not->toImplement($Expectation->value),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $shape  as it was written
     * @param  array<string, string>  $captures  what each `<Name>` of its namespace stands for in one folder
     * @return list<string> the names of the project in `except` and `mayNotUse` that stand for nothing, and so do nothing
     */
    public function missing(array $shape, array $captures = []): array
    {
        $replace = [];

        foreach ($captures as $name => $value) {
            $replace["<$name>"] = $value;
        }

        $names = [];
        $written = [...array_values((array) ($shape['except'] ?? [])), $shape['mayNotUse'] ?? []];
        array_walk_recursive($written, function (mixed $name) use (&$names, $replace): void {
            is_string($name) && $names[] = strtr($name, $replace);
        });

        return array_values(array_filter(array_unique($names), fn (string $name): bool => str_starts_with($name, "{$this->Shapes->namespace}\\")
            && ! in_array($name, $this->Shapes->classes, true) && $this->below($name) === [] && $this->matching($name) === []));
    }

    /** @return list<string> what each file below the namespace is named for */
    public function below(string $namespace): array
    {
        return array_values(array_filter($this->Shapes->classes, fn (string $class): bool => str_starts_with($class, "$namespace\\")));
    }

    /**
     * The folders with a file that a shape is for, with what each `<Name>` stands for in each. One without a `<Name>` stands for
     * itself, whether or not it is there.
     *
     * @param  string  $written  its namespace, as it was written
     * @return array<string, array<string, string>>
     */
    public function folders(string $written): array
    {
        if (! str_contains($written, '<')) {
            return [$written => []];
        }

        $regex = '#^'.preg_replace('/<(\w+)>/', '(?<$1>[^\\\\\\\\]*)', str_replace('\\', '\\\\', $written)).'$#';
        $folders = [];

        foreach ($this->Shapes->classes as $class) {
            for ($folder = substr($class, 0, (int) strrpos($class, '\\')); $folder !== ''; $folder = substr($folder, 0, (int) strrpos($folder, '\\'))) {
                if (preg_match($regex, $folder, $matches) === 1) {
                    $folders[$folder] = array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY);
                }
            }
        }

        ksort($folders, SORT_STRING);

        return $folders;
    }

    /**
     * The classes, with a folder of which all is held given as one. Pest is much faster so.
     *
     * @param  list<string>  $classes
     * @return list<string>
     */
    private function targets(array $classes): array
    {
        $all = array_count_values(array_merge([], ...array_map(self::foldersAbove(...), $this->Shapes->classes)));
        $held = array_count_values(array_merge([], ...array_map(self::foldersAbove(...), $classes)));

        return array_values(array_unique(array_map(function (string $class) use ($all, $held): string {
            // Above the namespace of the project, Pest finds nothing, and passes.
            $whole = array_find(self::foldersAbove($class), fn (string $folder): bool => str_starts_with("$folder\\", "{$this->Shapes->namespace}\\") && $held[$folder] === ($all[$folder] ?? 0));

            return $whole === null ? $class : "$whole\\";
        }, $classes)));
    }

    /** @return list<string> the namespaces that a class is in, the outermost first */
    private static function foldersAbove(string $class): array
    {
        $segments = explode('\\', $class);

        return array_map(fn (int $depth): string => implode('\\', array_slice($segments, 0, $depth)), range(1, count($segments) - 1));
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
            if (! str_starts_with($name, "{$this->Shapes->namespace}\\")) {
                $pestNames[] = $name;
            } elseif (str_contains($name, '*')) {
                array_push($pestNames, ...$this->matching($name));
            } else {
                $isFolder = $this->below($name) !== [] && ! in_array($name, $this->Shapes->classes, true);
                $pestNames[] = $isFolder ? "$name\\" : $name;
            }
        }

        return $pestNames;
    }

    /** @return list<string> */
    private function matching(string $name): array
    {
        return array_values(array_filter($this->Shapes->classes, fn (string $class): bool => fnmatch(str_replace('\\', '/', $name), str_replace('\\', '/', $class), FNM_PATHNAME)));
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
