<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenOperation;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These operators are not applied to something of this name. Register one for each kind of name. */
final readonly class ForbiddenOperation implements Preset
{
    /** The binary operators. `+` and `-` are also `++`, `--`, `+=` and `-=`, and the others their assignments. */
    public const array operators = [
        '+', '-', '*', '/', '%', '**', '.', '==', '!=', '===', '!==', '<', '<=', '>', '>=', '<=>', '&&', '||', 'and', 'or', 'xor',
        '&', '|', '^', '<<', '>>', '??',
    ];

    /** What it is applied with: a number that is written there, or anything. */
    private const array operands = ['literal', 'any'];

    /**
     * @param  string  $name  what an exemption calls it, as `ForbiddenOperationRule:name`, and its identifier
     * @param  string  $names  a regular expression for the names
     * @param  list<string>  $operators  some of the operators
     * @param  string  $message  what to do instead
     * @param  string  $operand  one of the operands
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. All of them without it
     * @param  list<BackedEnum|string>  $except  places it is not about, such as the class that does this
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     *
     * @throws InvalidArgumentException when an operator or the operand is not one of those, or there is no operator, which would report less without an error
     */
    public function __construct(
        private string $name,
        private string $names,
        private array $operators,
        private string $message,
        private string $operand = 'any',
        private ?array $in = null,
        private array $except = [],
        private array $mayMatchNothing = [],
    ) {
        $operators !== [] || throw new InvalidArgumentException("$name has no operators.");
        $unknown = array_diff($operators, self::operators);
        $unknown === [] || throw new InvalidArgumentException("$name has ".implode(' ', $unknown).' among its operators, which are '.implode(' ', self::operators).'.');
        in_array($operand, self::operands, true) || throw new InvalidArgumentException("$name has $operand as its operand, which is none of ".implode(', ', self::operands).'.');
    }

    public function define(): array
    {
        return [new PhpStanRule(ForbiddenOperationRule::class, [
            'names' => $this->names, 'operators' => $this->operators, 'message' => $this->message, 'operand' => $this->operand,
        ], $this->name, $this->in, $this->except, mayMatchNothing: $this->mayMatchNothing)];
    }
}
