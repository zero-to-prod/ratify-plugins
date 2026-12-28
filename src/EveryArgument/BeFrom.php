<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\TypeCombinator;
use Zerotoprod\Ratify\Name;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/** An object of a class from some places, or what is read from one. It is told by the type, as a variable's name says nothing. */
final readonly class BeFrom implements Checked
{
    /** @var list<string> */
    private array $places;

    /**
     * @param  list<BackedEnum|string>  $places  where the class may be from, as namespaces, classes or paths
     * @param  class-string|null  $attribute  what the class has to be marked with
     * @param  list<string>|null  $through  the methods whose result may be given instead of the object, such as `toArray`. Anything that is read from it may be without them
     *
     * @throws InvalidArgumentException when there is no place
     */
    public function __construct(array $places, private ?string $attribute = null, private ?array $through = null)
    {
        $places !== [] || throw new InvalidArgumentException('BeFrom has no place, so nothing would pass.');
        $this->places = Name::all($places);
    }

    public function check(ReflectionProvider $ReflectionProvider, Places $Places): void
    {
        $this->attribute === null || $ReflectionProvider->hasClass($this->attribute)
            || throw new InvalidArgumentException("`attribute` names $this->attribute, which does not exist.");
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        $Reflections = TypeCombinator::removeNull($Scope->getType($Expr))->getObjectClassReflections();

        if ($Reflections !== [] && array_all($Reflections, fn (ClassReflection $ClassReflection): bool => $Places->isIn($ClassReflection->getName(), ...$this->places)
            && ($this->attribute === null || $ClassReflection->getNativeReflection()->getAttributes($this->attribute) !== []))) {
            return true;
        }

        if ($Expr instanceof Expr\MethodCall || $Expr instanceof Expr\NullsafeMethodCall) {
            return ($this->through === null || Call::of($Expr, $Scope)?->is(...$this->through) === true) && $this->accepts($Expr->var, $Scope, $Places);
        }

        return $this->through === null && ($Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\NullsafePropertyFetch) && $this->accepts($Expr->var, $Scope, $Places);
    }

    public function replacements(Expr $Expr): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beFrom' => ['places' => $this->places, 'attribute' => $this->attribute, 'through' => $this->through]];
    }
}
