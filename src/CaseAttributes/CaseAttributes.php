<?php

namespace Zerotoprod\RatifyPlugins\CaseAttributes;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Each case of an enum has one of the attributes that says what it is, unless the enum says its cases need none. */
final readonly class CaseAttributes implements Preset
{
    /**
     * @param  list<class-string>  $attributes  the attributes of which each case needs one
     * @param  string|null  $instead  what to do instead, as a tip under each message
     * @param  string|null  $name  what an exemption calls it, as `CaseAttributesRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  list<class-string>  $unless  the attributes of an enum that say its cases need none
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when there is no attribute, which would report every case
     */
    public function __construct(
        private array $attributes,
        private ?string $instead = null,
        private ?string $name = null,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $unless = [],
        private ?string $identifier = null,
    ) {
        $attributes !== [] || throw new InvalidArgumentException('CaseAttributes has no attribute, so every case would be reported.');
    }

    public function define(): array
    {
        return [new PhpStanRule(
            CaseAttributesRule::class,
            [
                'attributes' => $this->attributes,
                'unless' => $this->unless,
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
            tip: $this->instead,
        )];
    }
}
