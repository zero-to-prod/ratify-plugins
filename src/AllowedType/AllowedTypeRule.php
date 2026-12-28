<?php

namespace Zerotoprod\RatifyPlugins\AllowedType;

use InvalidArgumentException;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use Zerotoprod\RatifyPlugins\PhpStan\BuiltIn;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/**
 * The parameters and results of methods are of these types, or null as well. The types of a docblock are read with those that are written.
 *
 * @implements NodeCheck<InClassMethodNode>
 */
final readonly class AllowedTypeRule implements NodeCheck
{
    /** @var list<string> */
    private array $builtIn;

    /** @var list<ClassMatcher> */
    private array $classes;

    /**
     * @internal
     *
     * @param  list<string|ClassMatcher>  $types  built-in names, and the matchers of the classes that will do
     * @param  list<string>  $targets  `parameter` and `return`
     * @param  list<string>  $methods
     *
     * @throws InvalidArgumentException when a built-in type is not one
     */
    public function __construct(
        array $types,
        private string $instead,
        private array $targets,
        private bool $lists,
        private array $methods,
    ) {
        $this->builtIn = array_values(array_filter($types, is_string(...)));
        $this->classes = array_values(array_filter($types, fn (mixed $type): bool => $type instanceof ClassMatcher));

        foreach ($this->builtIn as $name) {
            BuiltIn::assert((string) preg_replace('/\[\]$/', '', $name));
        }
    }

    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $MethodReflection = $Node->getMethodReflection();
        $method = $MethodReflection->getName();

        if (! Call::names($this->methods, $method)) {
            return [];
        }

        $Variant = $MethodReflection->getVariants()[0];
        $findings = [];

        foreach (in_array('parameter', $this->targets, true) ? $Variant->getParameters() : [] as $ParameterReflection) {
            if (! $this->isAllowed($ParameterReflection->getType())) {
                $findings[] = new Finding($Node->getStartLine(), "$method() takes \${$ParameterReflection->getName()}. $this->instead");
            }
        }

        if (in_array('return', $this->targets, true) && ! $this->isAllowed($Variant->getReturnType())) {
            $findings[] = new Finding($Node->getStartLine(), "$method() returns another type. $this->instead");
        }

        return $findings;
    }

    private function isAllowed(Type $Type): bool
    {
        $Given = TypeCombinator::removeNull($Type);

        // `?bool` where only `bool` is, and `Model|bool`, are each of what they may be.
        return array_all(TypeUtils::flattenTypes($Given), fn (Type $One): bool => $this->isOne($One));
    }

    private function isOne(Type $Type): bool
    {
        if ($Type->isArray()->yes()) {
            $Value = TypeCombinator::removeNull($Type->getIterableValueType());

            return array_any($this->builtIn, fn (string $name): bool => str_ends_with($name, '[]') && $this->isEach($Value, substr($name, 0, -2)))
                || ($this->lists && array_any($this->classes, fn (ClassMatcher $Matcher): bool => $Matcher->matchesType($Value)));
        }

        return array_any($this->builtIn, fn (string $name): bool => BuiltIn::is($Type, $name))
            || array_any($this->classes, fn (ClassMatcher $Matcher): bool => $Matcher->matchesType($Type));
    }

    private function isEach(Type $Type, string $name): bool
    {
        return array_all(TypeUtils::flattenTypes($Type), fn (Type $One): bool => BuiltIn::is($One, $name));
    }
}
