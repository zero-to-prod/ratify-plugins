<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenOperation;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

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
     * @param  list<string>  $operators  some of the operators
     * @param  string  $namesMatching  a regular expression for the names
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `ForbiddenOperationRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. All of them without it
     * @param  list<BackedEnum|string>  $except  places it is not about, such as the class that does this
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  string  $operand  one of the operands
     *
     * @throws InvalidArgumentException when an operator or the operand is not one of those, or there is no operator, which would report less without an error
     */
    public function __construct(
        private array $operators,
        private string $namesMatching,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private string $operand = 'any',
    ) {
        $operators !== [] || throw new InvalidArgumentException("$name has no operators.");
        Syntax::assertPattern($namesMatching, '`namesMatching`');
        $unknown = array_diff($operators, self::operators);
        $unknown === [] || throw new InvalidArgumentException("$name has ".implode(' ', $unknown).' among its operators, which are '.implode(' ', self::operators).'.');
        in_array($operand, self::operands, true) || throw new InvalidArgumentException("$name has $operand as its operand, which is none of ".implode(', ', self::operands).'.');
    }

    public function define(): array
    {
        return [new PhpStanRule(
            ForbiddenOperationRule::class,
            [
                'operators' => $this->operators,
                'namesMatching' => $this->namesMatching,
                'instead' => $this->instead,
                'operand' => $this->operand,
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
        )];
    }
}
