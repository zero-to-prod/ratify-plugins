<?php

namespace Zerotoprod\RatifyPlugins\CallArgument;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** What these calls are given is of this kind. Register one for each kind of argument. */
final readonly class CallArgument implements Preset
{
    /**
     * @param  string  $name  what an exemption calls it, as `CallArgumentRule:name`, and its identifier unless it has another
     * @param  non-empty-array<int|string, mixed>  $calls  as CallList takes them, with the position of the argument
     * @param  Argument|list<Argument>  $must  any one will do
     * @param  string  $message  what to do instead
     * @param  list<string>  $parameters  the names of the argument, for a call that gives it by name
     * @param  bool  $required  whether a call without the argument, or `foo(...)`, is reported
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     *
     * @throws InvalidArgumentException when there is no call, or nothing would pass
     */
    public function __construct(
        private string $name,
        private array $calls,
        private Argument|array $must,
        private string $message,
        private array $parameters = [],
        private bool $required = false,
        private ?array $in = null,
        private array $except = [],
        private ?string $identifier = null,
        private array $mayMatchNothing = [],
    ) {
        CallList::assertLists($calls, $name);
        $must !== [] || throw new InvalidArgumentException("$name has nothing that its argument must be.");
    }

    public function define(): array
    {
        return [new PhpStanRule(
            CallArgumentRule::class,
            [
                'calls' => $this->calls,
                'must' => $this->must instanceof Argument ? [$this->must] : $this->must,
                'message' => $this->message,
                'parameters' => $this->parameters,
                'required' => $this->required,
                'mayMatchNothing' => $this->mayMatchNothing,
            ],
            $this->name,
            $this->in,
            $this->except,
            $this->identifier,
            mayMatchNothing: $this->mayMatchNothing,
            mustExist: CallList::places($this->calls, $this->mayMatchNothing),
        )];
    }
}
