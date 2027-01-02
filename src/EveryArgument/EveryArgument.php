<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** What these calls are given is of this kind. Register one for each kind of argument. */
final readonly class EveryArgument implements Preset
{
    /**
     * @param  non-empty-array<int|string, mixed>  $calls  as CallList takes them, with the position of the argument
     * @param  Argument|list<Argument>  $must  any one will do
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `EveryArgumentRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     * @param  list<string>  $parameters  the names of the argument, for a call that gives it by name
     * @param  bool  $required  whether a call without the argument, or `foo(...)`, is reported
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when there is no call, or nothing would pass
     */
    public function __construct(
        private array $calls,
        private Argument|array $must,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $parameters = [],
        private bool $required = false,
        private ?string $identifier = null,
    ) {
        CallList::assertLists($calls, $name);
        $must !== [] || throw new InvalidArgumentException("$name has nothing that its argument must be.");
    }

    public function define(): array
    {
        return [new PhpStanRule(
            EveryArgumentRule::class,
            [
                'calls' => $this->calls,
                'must' => $this->must instanceof Argument ? [$this->must] : $this->must,
                'instead' => $this->instead,
                'parameters' => $this->parameters,
                'required' => $this->required,
                'mayMatchNothing' => $this->mayMatchNothing,
            ],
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
