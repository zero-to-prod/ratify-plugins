<?php

namespace Zerotoprod\RatifyPlugins\SourceKey;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * Each key of SomeModel::from([...]) is one that a property of the model is read from. from() ignores a key it does not
 * know, and leaves the property uninitialized without an error.
 *
 * With `keysFrom: attribute` a property is read from what the attribute names on it, and from nothing without one.
 * With `keysFrom: property` it is read from its own name where the attribute names nothing.
 *
 * It checks the DataModels in the `app` layer, and sees the outer array alone, so a nested model is built with its own from().
 *
 * @implements NodeCheck<Expr\StaticCall>
 */
final readonly class SourceKeyRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $methods  what builds a DataModel from an array
     * @param  class-string|null  $attribute  what says where a property is read from
     * @param  string  $attributeProperty  the property of the attribute that holds the key, as text or a case
     * @param  string  $keysFrom  `attribute` or `property`
     * @param  string  $dynamicKeys  `report` or `allow`, for a key that is only known when run
     *
     * @throws InvalidArgumentException when the attribute has no such property, or nothing says what a DataModel is, as no key would be checked
     */
    public function __construct(
        private Boundaries $Boundaries,
        private Places $Places,
        private ReflectionProvider $ReflectionProvider,
        private array $methods,
        private ?string $attribute,
        private string $attributeProperty,
        private string $keysFrom,
        private string $dynamicKeys,
    ) {
        if ($attribute !== null && ! property_exists($attribute, $attributeProperty)) {
            throw new InvalidArgumentException("attributeProperty names $attributeProperty, which $attribute does not have.");
        }

        if ($this->isOn() && ! $Boundaries->knowsNouns()) {
            throw new InvalidArgumentException('SourceKey checks how DataModels are built, and nothing says what one is. Register the plugin DataModels, or a ClassRole for dataModel.');
        }
    }

    public function getNodeType(): string
    {
        return Expr\StaticCall::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        if (! $Node->name instanceof Identifier || ! in_array($Node->name->toString(), $this->methods, true) || ! $Node->class instanceof Name
            || $Node->isFirstClassCallable()) {
            return [];
        }

        $Array = ($Node->getArgs()[0] ?? null)?->value;
        $class = $Scope->resolveName($Node->class);

        if (! $Array instanceof Expr\Array_ || ! $this->isChecked($class)) {
            return [];
        }

        $ClassReflection = $this->ReflectionProvider->getClass($class);
        $keys = $this->keys($ClassReflection);
        $errors = [];

        foreach ($Array->items as $ArrayItem) {
            if (! $this->isKnown($ArrayItem, $keys, $Scope)) {
                $errors[] = new Finding($ArrayItem->getStartLine(), $this->message($ClassReflection, $Node->name->toString()));
            }
        }

        return $errors;
    }

    /** Whether the project has said where the keys are. */
    private function isOn(): bool
    {
        return $this->keysFrom === 'property' || $this->attribute !== null;
    }

    /** Whether it is a DataModel of the project, and the project has said where its keys are. */
    private function isChecked(string $class): bool
    {
        return $this->isOn()
            && $this->Places->isIn($class, 'app')
            && $this->Boundaries->isNounClass($class);
    }

    /** @param  list<int|string>  $keys */
    private function isKnown(Node\ArrayItem $ArrayItem, array $keys, Scope $Scope): bool
    {
        $isAllowed = $this->dynamicKeys === 'allow';

        if ($ArrayItem->key === null) {
            // A spread could hold any key. Without one, the key is a number.
            return $ArrayItem->unpack && $isAllowed;
        }

        $written = $Scope->getType($ArrayItem->key)->getConstantStrings();

        return $written === [] ? $isAllowed : array_all($written, fn ($Type): bool => in_array($Type->getValue(), $keys, true));
    }

    /** @return list<int|string> what the model's properties are read from */
    private function keys(ClassReflection $ClassReflection): array
    {
        $keys = [];

        foreach ($ClassReflection->getNativeReflection()->getProperties() as $ReflectionProperty) {
            $named = [];

            foreach ($this->attribute === null ? [] : $ReflectionProperty->getAttributes($this->attribute) as $ReflectionAttribute) {
                // Unset where the attribute says something else of the property.
                $source = $ReflectionAttribute->newInstance()->{$this->attributeProperty} ?? null;
                $source = $source instanceof BackedEnum ? $source->value : $source;

                if (is_string($source) || is_int($source)) {
                    $named[] = $source;
                }
            }

            array_push($keys, ...($named === [] && $this->keysFrom === 'property' ? [$ReflectionProperty->getName()] : $named));
        }

        return $keys;
    }

    private function message(ClassReflection $ClassReflection, string $method): string
    {
        $call = "{$ClassReflection->getNativeReflection()->getShortName()}::$method()";

        return $this->keysFrom === 'attribute' && $this->attribute !== null
            ? "Write each key of $call as one that a property names in #[".Syntax::basename($this->attribute).'].'
            : "Write each key of $call as one that a property is read from.";
    }
}
