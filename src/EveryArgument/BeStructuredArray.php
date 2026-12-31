<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * A structured array: its keys are the values of one enum, its fixed string values are the values of one or more enums, and
 * its other values are dynamic. A nested array is checked the same way.
 */
final readonly class BeStructuredArray implements Checked
{
    /**
     * @param  class-string<BackedEnum>  $keys  the enum whose values name the keys
     * @param  class-string<BackedEnum>|list<class-string<BackedEnum>>  $values  the enum or enums whose values are the fixed string values
     * @param  bool  $nonEmpty  whether an empty array does not pass
     *
     * @throws InvalidArgumentException when there is no value enum
     */
    public function __construct(
        private string $keys,
        private string|array $values,
        private bool $nonEmpty = true,
    ) {
        $this->valueEnums() !== [] || throw new InvalidArgumentException('BeStructuredArray has no value enum, so nothing would pass.');
    }

    public function check(ReflectionProvider $ReflectionProvider, Places $Places): void
    {
        $this->Cases();
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        return $Expr instanceof Expr\Array_
            && (! $this->nonEmpty || $Expr->items !== [])
            && $this->validArray($Expr, $Scope);
    }

    public function replacements(Expr $Expr): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beStructuredArray' => [
            'keys' => $this->keys,
            'values' => $this->values,
            'nonEmpty' => $this->nonEmpty,
        ]];
    }

    private function validArray(Expr\Array_ $Array_, Scope $Scope): bool
    {
        foreach ($Array_->items as $item) {
            if ($item->unpack) {
                return false;
            }

            if ($item->key !== null && ! $this->isEnumValue($item->key, $Scope, [$this->keys])) {
                return false;
            }

            if (! $this->validValue($item->value, $Scope)) {
                return false;
            }
        }

        return true;
    }

    private function validValue(Expr $Expr, Scope $Scope): bool
    {
        if ($Expr instanceof String_) {
            return false;
        }

        if ($Expr instanceof Expr\ClassConstFetch) {
            return ! $Expr->class instanceof Name;
        }

        if ($Expr instanceof Expr\Array_) {
            return $this->validArray($Expr, $Scope);
        }

        if ($Expr instanceof Expr\PropertyFetch && $Expr->var instanceof Expr\ClassConstFetch) {
            return $this->isEnumValue($Expr, $Scope, $this->valueEnums());
        }

        return true;
    }

    /** @param  list<class-string<BackedEnum>>  $enums */
    private function isEnumValue(Expr $Expr, Scope $Scope, array $enums): bool
    {
        return $Expr instanceof Expr\PropertyFetch
            && $Expr->name instanceof Identifier
            && $Expr->name->toString() === 'value'
            && $Expr->var instanceof Expr\ClassConstFetch
            && $Expr->var->class instanceof Name
            && in_array($Scope->resolveName($Expr->var->class), $enums, true);
    }

    /** @return list<class-string<BackedEnum>> */
    private function valueEnums(): array
    {
        return is_array($this->values) ? $this->values : [$this->values];
    }

    private function Cases(): EnumCases
    {
        return new EnumCases(array_fill_keys([$this->keys, ...$this->valueEnums()], null));
    }
}
