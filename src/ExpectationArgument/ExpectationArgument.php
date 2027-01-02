<?php

namespace Zerotoprod\RatifyPlugins\ExpectationArgument;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\EveryArgument\Argument;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** What these mock expectation arguments are given is of a kind. Register one for each kind of argument. */
final readonly class ExpectationArgument implements Preset
{
    /**
     * @param  Argument|list<Argument>  $must  any one will do
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `ExpectationArgumentRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  list<string>  $expectations  the methods of an expectation chain, such as shouldReceive and shouldHaveReceived
     * @param  string  $with  the method of the expectation whose arguments are checked
     * @param  int|string|null  $position  the argument of `with`, an index, `last`, or null for every argument
     * @param  int  $minArguments  how many arguments `with` needs before any is checked
     * @param  list<string>  $parameters  the names of the argument, for a call that gives it by name
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when there is nothing that would pass, or an option would check nothing
     */
    public function __construct(
        private Argument|array $must,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $expectations = ['shouldReceive', 'shouldHaveReceived'],
        private string $with = 'with',
        private int|string|null $position = null,
        private int $minArguments = 0,
        private array $parameters = [],
        private ?string $identifier = null,
    ) {
        $must = $must instanceof Argument ? [$must] : $must;
        $must !== [] || throw new InvalidArgumentException("$name has nothing that its argument must be.");
        $expectations !== [] || throw new InvalidArgumentException("$name has no expectation method.");
        $with !== '' || throw new InvalidArgumentException("$name has no method whose arguments are checked.");
        ($position === null || $position === 'last' || (is_int($position) && $position >= 0))
            || throw new InvalidArgumentException("The position of $name is ".var_export($position, true).', which is not an index, `last` or null.');
        $minArguments >= 0 || throw new InvalidArgumentException("The minArguments of $name is $minArguments, which is not 0 or more.");
    }

    public function define(): array
    {
        return [new PhpStanRule(
            ExpectationArgumentRule::class,
            [
                'must' => $this->must instanceof Argument ? [$this->must] : $this->must,
                'instead' => $this->instead,
                'expectations' => $this->expectations,
                'with' => $this->with,
                'position' => $this->position,
                'minArguments' => $this->minArguments,
                'parameters' => $this->parameters,
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
        )];
    }
}
