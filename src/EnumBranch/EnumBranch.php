<?php

namespace Zerotoprod\RatifyPlugins\EnumBranch;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A method does not choose by the cases of an enum. Each case carries its answer, as an attribute, and the method reads it from there. */
final readonly class EnumBranch implements Preset
{
    /**
     * @param  list<BackedEnum|string>  $in  where methods do not choose by the cases of an enum, as namespaces, classes or paths
     * @param  string  $instead  what to do instead, which ends each message
     * @param  string|null  $name  what an exemption calls it, as `EnumBranchRule:name`, and its identifier
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  int  $maxCases  the most cases of one enum that a method may compare before it is a lookup. One case of an enum in a method of that enum is a lookup whatever this is
     *
     * @throws InvalidArgumentException when maxCases is below zero
     */
    public function __construct(
        private array $in,
        private string $instead = 'Put the answer on each case, as an attribute.',
        private ?string $name = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private int $maxCases = 1,
    ) {
        $maxCases >= 0 || throw new InvalidArgumentException('EnumBranch has a maxCases below zero, which is no number of cases.');
    }

    public function define(): array
    {
        return [new PhpStanRule(
            EnumBranchRule::class,
            ['instead' => $this->instead, 'maxCases' => $this->maxCases],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
        )];
    }
}
