<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use ReflectionEnum;
use ReflectionMethod;

/** The enums that some texts are the cases of, such as paths or keys: whether an expression is a case of one, and which case a text is. */
final readonly class EnumCases
{
    /** @var array<class-string<BackedEnum>, ?string> */
    private array $enums;

    /**
     * @param  array<string, ?string>  $enums  the method of each enum that gives its texts, or null for the value of the case
     *
     * @throws InvalidArgumentException when an enum or its method does not exist, or cannot be used
     */
    public function __construct(array $enums)
    {
        $checked = [];

        foreach ($enums as $enum => $method) {
            if (! enum_exists($enum) || ! is_subclass_of($enum, BackedEnum::class) || new ReflectionEnum($enum)->getBackingType()?->getName() !== 'string') {
                throw new InvalidArgumentException("$enum is not an enum of strings.");
            }

            if ($method !== null && (! method_exists($enum, $method) || new ReflectionMethod($enum, $method)->getNumberOfRequiredParameters() > 0)) {
                throw new InvalidArgumentException("$enum::$method() does not exist or needs an argument.");
            }

            $checked[$enum] = $method;
        }

        $this->enums = $checked;
    }

    /** Whether the expression is `Enum::case->value`, and no more than that. */
    public function isValue(?Node $Node): bool
    {
        return $Node instanceof Expr\PropertyFetch && $Node->name instanceof Identifier && $Node->name->toString() === 'value' && $this->isOfCase($Node->var);
    }

    /** Whether the expression is `Enum::case->value` or `Enum::case->method()`, or a text joined with `.` that begins with one. */
    public function isText(?Node $Node): bool
    {
        $First = Syntax::leftmost($Node);

        return $this->isValue($First) || ($First instanceof Expr\MethodCall && $this->isOfCase($First->var));
    }

    /** What to write for the text, when it is that of one case alone. */
    public function expressionOf(string $text): ?Expr
    {
        $found = [];

        foreach ($this->enums as $enum => $method) {
            foreach ($enum::cases() as $Case) {
                if ($text === ($method === null ? $Case->value : $Case->{$method}())) {
                    $found[] = $method === null ? Syntax::caseValue($Case) : new Expr\MethodCall(Syntax::enumCase($Case), $method);
                }
            }
        }

        return count($found) === 1 ? $found[0] : null;
    }

    /** The enums by their short names, for a message: `Web or Api`. */
    public function describe(): string
    {
        return implode(' or ', array_map(Syntax::basename(...), array_keys($this->enums)));
    }

    private function isOfCase(Node $Node): bool
    {
        return $Node instanceof Expr\ClassConstFetch && $Node->class instanceof Name && array_key_exists($Node->class->toString(), $this->enums);
    }
}
