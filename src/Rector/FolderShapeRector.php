<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\NodeFinder;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Exception\Configuration\InvalidConfigurationException;
use Rector\PhpParser\AstResolver;
use Rector\Rector\AbstractRector;
use Rector\Reflection\ReflectionResolver;

/**
 * Gives each class of CLASSES what is asked of it:
 *
 * - `final`: makes the class final, unless it is abstract
 * - `readonly`: makes the class readonly, unless that would break it
 * - `traits`: uses each trait
 * - `attributes`: puts each attribute on the class
 * - `parameters`: `inject` puts an attribute on each parameter whose type is in a namespace, and `order` sorts the
 *   parameters that have the attributes it lists
 *
 * Which classes those are, and what is asked of each, is settled before, from the rules. Configure it once: Rector replaces
 * CLASSES when it is configured again.
 *
 * It says nothing about what it leaves alone, so something else has to check the result. It sees one file at a time, so
 * a class that others extend has to be abstract or left out, or it is made final.
 *
 * @phpstan-type Written array{
 *     final?: true, readonly?: true, traits?: list<class-string>, attributes?: list<class-string>,
 *     parameters?: array{inject?: array<string, class-string>, order?: list<class-string>},
 * }
 *
 * @internal
 */
final class FolderShapeRector extends AbstractRector implements ConfigurableRectorInterface
{
    use FindsPropertyWrites;
    use ImportsClasses;

    public const string CLASSES = 'classes';

    private const array options = ['final', 'readonly', 'traits', 'attributes', 'parameters'];

    /** @var array<string, Written> by class */
    private array $classes = [];

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
        private readonly ReflectionResolver $ReflectionResolver,
        private readonly AstResolver $AstResolver,
    ) {}

    /** @param  array<mixed>  $configuration */
    public function configure(array $configuration): void
    {
        $unknown = array_diff(array_keys($configuration), [self::CLASSES]);

        if ($unknown !== []) {
            throw new InvalidConfigurationException('Unknown: '.implode(', ', $unknown).'. Put the classes under FolderShapeRector::CLASSES.');
        }

        /** @var array<string, Written> $classes */
        $classes = $configuration[self::CLASSES] ?? [];

        foreach ($classes as $class => $written) {
            $unknown = array_diff(array_keys($written), self::options);
            $unknown === [] || throw new InvalidConfigurationException("$class has unknown options: ".implode(', ', $unknown).'.');
            $unknown = array_diff(array_keys($written['parameters'] ?? []), ['inject', 'order']);
            $unknown === [] || throw new InvalidConfigurationException("$class has unknown parameters options: ".implode(', ', $unknown).'.');
        }

        $this->classes = $classes;
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /** @param  Class_  $node */
    public function refactor(Node $node): ?Class_
    {
        if ($node->isAnonymous()) {
            return null;
        }

        $shape = $this->classes[(string) $this->getName($node)] ?? [];
        $hasChanged = false;

        // Asked first, as the traits and attributes that are added are not yet known to reflection.
        if (($shape['readonly'] ?? false) && $this->canBeReadonly($node, $shape['traits'] ?? [])) {
            $node->flags |= Modifiers::READONLY;
            $hasChanged = true;
        }

        if (($shape['final'] ?? false) && ! $node->isFinal() && ! $node->isAbstract()) {
            $node->flags |= Modifiers::FINAL;
            $hasChanged = true;
        }

        // Each is put before the last, so that they end up as listed.
        foreach (array_reverse($shape['traits'] ?? []) as $trait) {
            $hasChanged = $this->addTrait($node, $trait) || $hasChanged;
        }

        foreach ($shape['attributes'] ?? [] as $attribute) {
            $hasChanged = $this->addAttribute($node, $attribute) || $hasChanged;
        }

        if (isset($shape['parameters'])) {
            $hasChanged = $this->shapeParameters($node, $shape['parameters']) || $hasChanged;
        }

        return $hasChanged ? $node : null;
    }

    /** Whether the class is in the namespace, or below it. A class of that very name is not. */
    private function covers(string $pattern, string $class): bool
    {
        return preg_match('#^'.str_replace('\*', '[^\\\\]*', preg_quote(trim($pattern, '\\'), '#')).'\\\\#i', $class) === 1;
    }

    private function addTrait(Class_ $Class_, string $trait): bool
    {
        foreach ($Class_->getTraitUses() as $TraitUse) {
            foreach ($TraitUse->traits as $Name) {
                if ($this->isClass($Name, $trait)) {
                    return false;
                }
            }
        }

        // It may come with another trait, or from the parent.
        if ($this->fetchClassLikeReflection($Class_)?->hasTraitUse(ltrim($trait, '\\'))) {
            return false;
        }

        array_unshift($Class_->stmts, new TraitUse([$this->nameOf($trait)]));

        return true;
    }

    private function addAttribute(Class_|Param $Node, string $attribute): bool
    {
        if ($this->hasAttribute($Node, $attribute)) {
            return false;
        }

        $Node->attrGroups[] = new AttributeGroup([new Attribute($this->nameOf($attribute))]);

        return true;
    }

    private function hasAttribute(Class_|Param $Node, string $attribute): bool
    {
        foreach ($Node->attrGroups as $AttributeGroup) {
            foreach ($AttributeGroup->attrs as $Attribute) {
                if ($this->isClass($Attribute->name, $attribute)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param  array{inject?: array<string, class-string>, order?: list<class-string>}  $parameters */
    private function shapeParameters(Class_ $Class_, array $parameters): bool
    {
        $hasChanged = false;

        foreach ($Class_->getMethods() as $ClassMethod) {
            // What is not public is called from here, by position.
            if (! $ClassMethod->isPublic()) {
                continue;
            }

            foreach ($ClassMethod->params as $Param) {
                $attribute = $Param->variadic ? null : $this->injected($Param, $parameters['inject'] ?? []);

                if ($attribute !== null) {
                    $hasChanged = $this->addAttribute($Param, $attribute) || $hasChanged;
                }
            }

            $hasChanged = $this->orderParameters($ClassMethod, $parameters['order'] ?? []) || $hasChanged;
        }

        return $hasChanged;
    }

    /** @param  array<string, class-string>  $inject */
    private function injected(Param $Param, array $inject): ?string
    {
        $types = $Param->type instanceof Node ? new NodeFinder()->findInstanceOf([$Param->type], Name::class) : [];

        foreach ($inject as $pattern => $attribute) {
            if (array_any($types, fn (Name $Name): bool => $this->covers($pattern, $Name->toString()))) {
                return $attribute;
            }
        }

        return null;
    }

    /**
     * Sorts the attributed parameters among the places they already hold, so the others do not move.
     *
     * @param  list<class-string>  $order
     */
    private function orderParameters(ClassMethod $ClassMethod, array $order): bool
    {
        $ranked = [];

        foreach ($ClassMethod->params as $position => $Param) {
            foreach ($order as $rank => $attribute) {
                if (! $Param->variadic && $this->hasAttribute($Param, $attribute)) {
                    $ranked[$position] = [$rank, $Param];

                    break;
                }
            }
        }

        $sorted = array_values($ranked);
        usort($sorted, fn (array $first, array $second): int => $first[0] <=> $second[0]);

        if (array_column($sorted, 1) === array_column($ranked, 1)) {
            return false;
        }

        $params = $ClassMethod->params;

        foreach (array_keys($ranked) as $index => $position) {
            $params[$position] = $sorted[$index][1];
        }

        // PHP ignores the default of a parameter that has a required one after it.
        if ($this->countIgnoredDefaults($params) > $this->countIgnoredDefaults($ClassMethod->params)) {
            return false;
        }

        $ClassMethod->params = array_values($params);

        return true;
    }

    /** @param  array<Param>  $params */
    private function countIgnoredDefaults(array $params): int
    {
        $ignored = 0;
        $defaults = 0;

        foreach ($params as $Param) {
            if ($Param->default instanceof Expr) {
                $defaults++;
            } elseif (! $Param->variadic) {
                $ignored = $defaults;
            }
        }

        return $ignored;
    }

    /**
     * Whether `readonly` can be added without PHP refusing the class, or a later write.
     *
     * @param  list<class-string>  $traits  those about to be added
     */
    private function canBeReadonly(Class_ $Class_, array $traits): bool
    {
        // A readonly class and one that is not cannot extend one another, and only one of the two is in this file.
        if ($Class_->isReadonly() || $Class_->isAbstract() || $Class_->extends instanceof Name || $this->hasAttribute($Class_, 'AllowDynamicProperties')) {
            return false;
        }

        foreach ($Class_->getProperties() as $Property) {
            if ($Property->isStatic() || ! $Property->type instanceof Node || $Property->hooks !== []) {
                return false;
            }

            foreach ($Property->props as $PropertyItem) {
                if ($PropertyItem->default instanceof Expr) {
                    return false;
                }
            }
        }

        foreach ($Class_->getMethod('__construct')->params ?? [] as $Param) {
            if ($Param->isPromoted() && (! $Param->type instanceof Node || $Param->hooks !== [])) {
                return false;
            }
        }

        $ClassReflection = $this->fetchClassLikeReflection($Class_);

        if (! $ClassReflection instanceof ClassReflection) {
            return false;
        }

        $Traits = $ClassReflection->getTraits(true);

        foreach ($traits as $trait) {
            if (! $this->reflectionProvider->hasClass($trait)) {
                return false;
            }

            $Trait = $this->reflectionProvider->getClass($trait);
            $Traits = [...$Traits, $Trait, ...$Trait->getTraits(true)];
        }

        foreach ($Traits as $Trait) {
            $Trait_ = $this->AstResolver->resolveClassFromClassReflection($Trait);

            if ($Trait->getNativeReflection()->getProperties() !== [] || ($Trait_ instanceof Node && $this->writesProperties($Trait_, $ClassReflection->getName()))) {
                return false;
            }
        }

        return ! $this->writesProperties($Class_, $ClassReflection->getName());
    }

    private function isClass(Name $Name, string $class): bool
    {
        $added = $Name->getAttribute(self::addedClass);

        return strcasecmp(is_string($added) ? $added : $Name->toString(), ltrim($class, '\\')) === 0;
    }
}
