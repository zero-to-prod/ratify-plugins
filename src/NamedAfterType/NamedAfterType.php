<?php

namespace Zerotoprod\RatifyPlugins\NamedAfterType;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A parameter or property of a class type is named after that class, in its exact casing. Register one for each reason. */
final readonly class NamedAfterType implements Preset
{
    /** What may be named. A promoted parameter is both of the first two. */
    private const array targets = ['parameter', 'property'];

    /**
     * @param  string  $name  what an exemption calls it, as `NamedAfterTypeRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  list<string>  $targets  some of `parameter` and `property`
     *
     * @throws InvalidArgumentException when the targets are none, or not of those, which would report less without an error
     */
    public function __construct(
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $targets = ['parameter', 'property'],
    ) {
        $targets !== [] && array_diff($targets, self::targets) === []
            || throw new InvalidArgumentException("The targets of $name are ".implode(', ', $targets).'. Give some of '.implode(', ', self::targets).'.');
    }

    public function define(): array
    {
        return [new PhpStanRule(
            NamedAfterTypeRule::class,
            ['targets' => $this->targets],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
        )];
    }
}
