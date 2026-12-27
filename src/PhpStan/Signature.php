<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Reflection\ParametersAcceptor;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/** What the one method of a class takes and returns: values and DataModels, and what else a rule lets it. */
final readonly class Signature
{
    public function __construct(private Boundaries $Boundaries) {}

    /**
     * The parameters that are none of these: scalars, DataModels, values, enums, or null as well. None when the project has no DataModels to take instead.
     *
     * @param  list<string>  $classes  what else it may take
     * @param  bool  $arrays  whether an array of them will do
     * @return list<string>
     */
    public function wrongParameters(ClassReflection $ClassReflection, string $method, array $classes = [], bool $arrays = false): array
    {
        if (! $this->Boundaries->knowsNouns()) {
            return [];
        }

        return array_values(array_map(
            fn (ParameterReflection $ParameterReflection): string => $ParameterReflection->getName(),
            array_filter(
                self::of($ClassReflection, $method)->getParameters(),
                fn (ParameterReflection $ParameterReflection): bool => ! $this->Boundaries->isInput($ParameterReflection->getType(), $classes, $arrays),
            ),
        ));
    }

    public function returns(ClassReflection $ClassReflection, string $method): Type
    {
        return self::of($ClassReflection, $method)->getReturnType();
    }

    /** Whether it is a DataModel, a list of them, or null as well. Everything is when the project has none. */
    public function isResult(Type $Type): bool
    {
        $Type = TypeCombinator::removeNull($Type);
        $classes = ($Type->isArray()->yes() ? $Type->getIterableValueType() : $Type)->getObjectClassNames();

        return ! $this->Boundaries->knowsNouns() || ($classes !== [] && array_all($classes, $this->Boundaries->isNounClass(...)));
    }

    /**
     * Whether it is one of the types: `bool`, `int`, `float`, `string` or `void`, or `scalar` or a class, or null as well.
     *
     * @param  list<string>  $names
     */
    public function isOneOf(Type $Type, array $names): bool
    {
        $Given = TypeCombinator::removeNull($Type);
        $builtIn = [
            'bool' => $Type->isBoolean(), 'int' => $Type->isInteger(), 'float' => $Type->isFloat(), 'string' => $Type->isString(),
            'void' => $Type->isVoid(), 'scalar' => $Given->isScalar(),
        ];
        $classes = $Given->getObjectClassNames();

        return array_any($names, fn (string $name): bool => isset($builtIn[$name]) && $builtIn[$name]->yes())
            || ($classes !== [] && array_all($classes, fn (string $class): bool => $this->Boundaries->isAny($class, $names)));
    }

    private static function of(ClassReflection $ClassReflection, string $method): ParametersAcceptor
    {
        return $ClassReflection->getNativeMethod($method)->getVariants()[0];
    }
}
