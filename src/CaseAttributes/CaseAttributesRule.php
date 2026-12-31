<?php

namespace Zerotoprod\RatifyPlugins\CaseAttributes;

use PhpParser\Node;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * Every case of an enum in these places has one of the attributes that say what it is, unless the enum has one that says
 * its cases need none. Attribute names are resolved through the scope, so imports and aliases work.
 *
 * @implements NodeCheck<Stmt\Enum_>
 */
final readonly class CaseAttributesRule implements NodeCheck
{
    /** @var array<string, true> */
    private array $caseAttributes;

    /** @var array<string, true> */
    private array $enumAttributes;

    /**
     * @internal
     *
     * @param  list<class-string>  $attributes
     * @param  list<class-string>  $unless
     */
    public function __construct(private array $attributes, private array $unless)
    {
        $this->caseAttributes = array_fill_keys(array_map(static fn (string $attribute): string => strtolower(ltrim($attribute, '\\')), $attributes), true);
        $this->enumAttributes = array_fill_keys(array_map(static fn (string $attribute): string => strtolower(ltrim($attribute, '\\')), $unless), true);
    }

    public function getNodeType(): string
    {
        return Stmt\Enum_::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        if ($this->hasAny($Node->attrGroups, $this->enumAttributes, $Scope)) {
            return [];
        }

        $findings = [];

        foreach ($Node->stmts as $Stmt) {
            if ($Stmt instanceof Stmt\EnumCase && ! $this->hasAny($Stmt->attrGroups, $this->caseAttributes, $Scope)) {
                $findings[] = new Finding(
                    $Stmt->getStartLine(),
                    'Give the case an attribute that says what it is: '.$this->names().'.',
                );
            }
        }

        return $findings;
    }

    /**
     * @param  array<AttributeGroup>  $attrGroups
     * @param  array<string, true>  $wanted
     */
    private function hasAny(array $attrGroups, array $wanted, Scope $Scope): bool
    {
        foreach ($attrGroups as $AttributeGroup) {
            foreach ($AttributeGroup->attrs as $Attribute) {
                if (isset($wanted[strtolower(ltrim($Scope->resolveName($Attribute->name), '\\'))])) {
                    return true;
                }
            }
        }

        return false;
    }

    /** The names of the attributes that a case may have, as `Derived, Composed or Column`. */
    private function names(): string
    {
        $names = array_map(Syntax::basename(...), $this->attributes);

        return count($names) === 1
            ? $names[0]
            : implode(', ', array_slice($names, 0, -1)).' or '.$names[count($names) - 1];
    }
}
