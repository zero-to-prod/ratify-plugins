<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCall;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These calls are not made, or not here. Register one for each reason. */
final readonly class ForbiddenCall implements Preset
{
    /**
     * @param  string  $name  what an exemption calls it, as `ForbiddenCallRule:name`, and its identifier unless it has another
     * @param  non-empty-array<int|string, mixed>  $calls  functions, and by class, trait or place the methods. CallList says what each entry means
     * @param  string  $message  what to do instead
     * @param  int  $minArguments  a call with fewer is allowed
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     *
     * @throws InvalidArgumentException when there is no call, which would report nothing
     */
    public function __construct(
        private string $name,
        private array $calls,
        private string $message,
        private int $minArguments = 0,
        private ?array $in = null,
        private array $except = [],
        private ?string $identifier = null,
        private array $mayMatchNothing = [],
    ) {
        CallList::assertLists($calls, $name);
    }

    public function define(): array
    {
        return [new PhpStanRule(
            ForbiddenCallRule::class,
            ['calls' => $this->calls, 'message' => $this->message, 'minArguments' => $this->minArguments, 'mayMatchNothing' => $this->mayMatchNothing],
            $this->name,
            $this->in,
            $this->except,
            $this->identifier,
            mayMatchNothing: $this->mayMatchNothing,
            mustExist: CallList::places($this->calls, $this->mayMatchNothing),
        )];
    }
}
