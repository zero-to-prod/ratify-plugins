<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenString;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These strings are not written here. Register one for each set of strings. */
final readonly class ForbiddenString implements Preset
{
    /**
     * @param  list<string>  $strings  the texts that are not written
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `ForbiddenStringRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when there is no string, which would report nothing
     */
    public function __construct(
        private array $strings,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private ?string $identifier = null,
    ) {
        $strings !== [] || throw new InvalidArgumentException("$name has no string, so nothing would be reported.");
    }

    public function define(): array
    {
        return [new PhpStanRule(
            ForbiddenStringRule::class,
            ['strings' => $this->strings, 'instead' => $this->instead],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
        )];
    }
}
