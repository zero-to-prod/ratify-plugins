<?php

namespace Zerotoprod\RatifyPlugins\KnownKeys;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * Each key of an array written for a builder, as in SomeModel::from([...]), is one that a property of the model is read from. A builder
 * that ignores a key it does not know leaves the property unset without an error. It sees the outer array alone.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class KnownKeysRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  array<string, int>  $builders  what builds one, with the position of the array
     * @param  class-string|null  $attribute
     *
     * @throws InvalidArgumentException when the attribute has no such property
     */
    public function __construct(
        private ReflectionProvider $ReflectionProvider,
        private ClassMatcher $of,
        private array $builders,
        private ?string $attribute,
        private ?string $attributeProperty,
        private bool $orPropertyName,
        private bool $allowDynamic,
    ) {
        if ($attribute !== null && ! property_exists($attribute, (string) $attributeProperty)) {
            throw new InvalidArgumentException("attributeProperty names $attributeProperty, which $attribute does not have.");
        }
    }

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Call = Call::visited($Node, $Scope);

        if (! $Call?->on instanceof Name || $Call->name === null) {
            return [];
        }

        $builder = array_find(array_keys($this->builders), fn (string $builder): bool => $Call->is($builder));
        $Array = $builder === null ? null : $Call->argument($this->builders[$builder]);
        $class = $Scope->resolveName($Call->on);

        if (! $Array instanceof Expr\Array_ || ! $this->of->matches($class)) {
            return [];
        }

        $ClassReflection = $this->ReflectionProvider->getClass($class);
        $keys = $this->keys($ClassReflection);
        $findings = [];

        foreach ($Array->items as $ArrayItem) {
            if (! $this->isKnown($ArrayItem, $keys, $Scope)) {
                $findings[] = new Finding($ArrayItem->getStartLine(), $this->message($ClassReflection, $Call->name));
            }
        }

        return $findings;
    }

    /** @param  list<int|string>  $keys */
    private function isKnown(Node\ArrayItem $ArrayItem, array $keys, Scope $Scope): bool
    {
        if ($ArrayItem->key === null) {
            // A spread could hold any key. Without one, the key is a number.
            return $ArrayItem->unpack && $this->allowDynamic;
        }

        $written = $Scope->getType($ArrayItem->key)->getConstantStrings();

        return $written === [] ? $this->allowDynamic : array_all($written, fn ($Type): bool => in_array($Type->getValue(), $keys, true));
    }

    /** @return list<int|string> what the model's properties are read from */
    private function keys(ClassReflection $ClassReflection): array
    {
        $keys = [];

        foreach ($ClassReflection->getNativeReflection()->getProperties() as $ReflectionProperty) {
            $named = [];

            foreach ($this->attribute === null ? [] : $ReflectionProperty->getAttributes($this->attribute) as $ReflectionAttribute) {
                // Unset where the attribute says something else of the property.
                $source = $ReflectionAttribute->newInstance()->{(string) $this->attributeProperty} ?? null;
                $source = $source instanceof BackedEnum ? $source->value : $source;

                if (is_string($source) || is_int($source)) {
                    $named[] = $source;
                }
            }

            array_push($keys, ...($named === [] && $this->orPropertyName ? [$ReflectionProperty->getName()] : $named));
        }

        return $keys;
    }

    private function message(ClassReflection $ClassReflection, string $method): string
    {
        $name = $ClassReflection->getNativeReflection()->getShortName();
        $call = $method === '__construct' ? "new $name" : "$name::$method()";

        return $this->attribute !== null && ! $this->orPropertyName
            ? "Write each key of $call as one that a property names in #[".Syntax::basename($this->attribute).'].'
            : "Write each key of $call as one that a property is read from.";
    }
}
