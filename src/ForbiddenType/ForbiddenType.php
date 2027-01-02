<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenType;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** A declaration does not use these types, always or when it has one of these names. Register one for each reason. */
final readonly class ForbiddenType implements Preset
{
    /** What may be declared. A promoted parameter is both of the first two. */
    private const array targets = ['parameter', 'property', 'return', 'constant'];

    /**
     * @param  list<string>  $types  built-in types in lower case, or classes, each with those that extend it
     * @param  string  $instead  what to declare instead
     * @param  string  $name  what an exemption calls it, as `ForbiddenTypeRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  list<string>  $targets  some of the targets
     * @param  string|null  $namesMatching  a regular expression for the names it is about, which are of functions for a result. All of them without it
     *
     * @throws InvalidArgumentException when there is no type, or the targets are none, or not of those, which would report less without an error
     */
    public function __construct(
        private array $types,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $targets = ['parameter', 'property'],
        private ?string $namesMatching = null,
    ) {
        $types !== [] || throw new InvalidArgumentException("$name forbids no type.");
        $namesMatching === null || Syntax::assertPattern($namesMatching, '`namesMatching`');
        $targets !== [] && array_diff($targets, self::targets) === []
            || throw new InvalidArgumentException("The targets of $name are ".implode(', ', $targets).'. Give some of '.implode(', ', self::targets).'.');
    }

    public function define(): array
    {
        return [new PhpStanRule(
            ForbiddenTypeRule::class,
            [
                'types' => $this->types,
                'instead' => $this->instead,
                'targets' => $this->targets,
                ...array_filter(['namesMatching' => $this->namesMatching]),
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
        )];
    }
}
