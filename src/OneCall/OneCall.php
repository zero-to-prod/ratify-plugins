<?php

namespace Zerotoprod\RatifyPlugins\OneCall;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Each class here makes one of these calls, once. */
final readonly class OneCall implements Preset
{
    /**
     * @param  non-empty-array<int|string, mixed>  $calls  every way to reach the thing, as CallList takes them
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `OneCallRule:name`, and its identifier
     * @param  list<BackedEnum|string>  $in  the folders of the classes, as namespaces, classes or paths
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     *
     * @throws InvalidArgumentException when there is no call, which would report nothing
     */
    public function __construct(
        private array $calls,
        private string $instead,
        private string $name,
        private array $in,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
    ) {
        CallList::assertLists($calls, $name);
    }

    public function define(): array
    {
        return [new PhpStanRule(
            OneCallRule::class,
            ['calls' => $this->calls, 'instead' => $this->instead, 'mayMatchNothing' => $this->mayMatchNothing],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            mustExist: CallList::places($this->calls, $this->mayMatchNothing),
        )];
    }
}
