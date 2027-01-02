<?php

namespace Zerotoprod\RatifyPlugins\ClassNameString;

use BackedEnum;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A string literal that names a class is written as Foo::class. Register one for each place. */
final readonly class ClassNameString implements Preset
{
    /**
     * @param  string  $name  what an exemption calls it, as `ClassNameStringRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     */
    public function __construct(
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private ?string $identifier = null,
    ) {}

    public function define(): array
    {
        return [new PhpStanRule(
            ClassNameStringRule::class,
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
        )];
    }
}
