<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCall;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selectors\HavingAttribute;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These calls are not made, or not here. Register one for each reason. */
final readonly class ForbiddenCall implements Preset
{
    /**
     * @param  non-empty-array<int|string, mixed>  $calls  functions, and by class, trait or place the methods. CallList says what each entry means
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `ForbiddenCallRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string|HavingAttribute>  $except  places it is not about, and the classes that have an attribute are not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     * @param  int  $minArguments  a call with fewer is allowed
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when there is no call, which would report nothing
     */
    public function __construct(
        private array $calls,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private int $minArguments = 0,
        private ?string $identifier = null,
    ) {
        CallList::assertLists($calls, $name);
    }

    public function define(): array
    {
        return [new PhpStanRule(
            ForbiddenCallRule::class,
            ['calls' => $this->calls, 'instead' => $this->instead, 'minArguments' => $this->minArguments, 'mayMatchNothing' => $this->mayMatchNothing],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
            mustExist: CallList::places($this->calls, $this->mayMatchNothing),
        )];
    }
}
