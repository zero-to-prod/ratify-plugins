<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenDecision;

use BackedEnum;
use DateTimeInterface;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A condition here is an answer, not a calculation. It leaves working one out to a class that decides. */
final readonly class ForbiddenDecision implements Preset
{
    /** Classes whose methods work out an answer from plain data, as a function does. */
    public const array computing = [DateTimeInterface::class];

    /**
     * @param  list<BackedEnum|string>  $in  where decisions are not made, as namespaces, classes or paths
     * @param  string  $instead  what to do instead
     * @param  string|null  $name  what an exemption calls it, as `ForbiddenDecisionRule:name`, and its identifier
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  list<string>  $asking  functions that only ask, such as is_null
     * @param  list<string>  $branching  functions that branch on their first argument
     * @param  list<class-string>  $computing  classes whose methods work out an answer
     */
    public function __construct(
        private array $in,
        private string $instead = 'Move it to a class that decides.',
        private ?string $name = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $asking = [],
        private array $branching = [],
        private array $computing = self::computing,
    ) {}

    public function define(): array
    {
        return [new PhpStanRule(
            ForbiddenDecisionRule::class,
            [
                'instead' => $this->instead,
                'asking' => $this->asking,
                'branching' => $this->branching,
                'computing' => $this->computing,
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
        )];
    }
}
