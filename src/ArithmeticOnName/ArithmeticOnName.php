<?php

namespace Zerotoprod\RatifyPlugins\ArithmeticOnName;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** What has one of these names is counted by a class of the project, not where it is read. Register one for each kind of name. */
final readonly class ArithmeticOnName implements Plugin
{
    /** What counts. `+` and `-` are also `++`, `--`, `+=` and `-=`. */
    private const array operators = ['+', '-', '*', '/', '%', '**'];

    /** What it is counted with: a number that is written there, or anything. */
    private const array operands = ['literal', 'any'];

    /**
     * @param  string  $name  what an exemption calls it, as `ArithmeticOnNameRule:name`, and its identifier
     * @param  string  $names  a regular expression for the names
     * @param  list<class-string>  $use  the classes that count, and may
     * @param  list<string>  $operators  some of the operators
     * @param  string  $operand  one of the operands
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as folders, namespaces, classes or paths. All of them without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     *
     * @throws InvalidArgumentException when an operator or the operand is not one of those, or there is no operator, which would report less without an error
     */
    public function __construct(
        private string $name,
        private string $names,
        private array $use,
        private array $operators = ['+', '-'],
        private string $operand = 'literal',
        private ?array $in = null,
        private array $except = [],
    ) {
        $operators !== [] || throw new InvalidArgumentException("$name has no operators. Give some of ".implode(' ', self::operators).', or leave them out for + and -.');
        $unknown = array_diff($operators, self::operators);
        $unknown === [] || throw new InvalidArgumentException("$name has ".implode(' ', $unknown).' among its operators, which are '.implode(' ', self::operators).'.');
        in_array($operand, self::operands, true) || throw new InvalidArgumentException("$name has $operand as its operand, which is none of ".implode(', ', self::operands).'.');
    }

    public function plugins(): array
    {
        $given = array_filter([
            'operators' => $this->operators === ['+', '-'] ? [] : $this->operators, 'operand' => $this->operand === 'literal' ? null : $this->operand,
        ]);

        return [new PhpStanRule(ArithmeticOnNameRule::class, ['names' => $this->names, 'use' => $this->use, ...$given], $this->name, $this->in, [...$this->except, ...$this->use])];
    }
}
