<?php

namespace Zerotoprod\RatifyPlugins\Laravel\LoadedRelation;

use BackedEnum;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A relation is not read as a property, which queries the database when it was not loaded. */
final readonly class LoadedRelation implements Preset
{
    /**
     * @param  string|null  $instead  what to do instead
     * @param  string|null  $name  what an exemption calls it, as `LoadedRelationRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about, such as those of the queries
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     */
    public function __construct(
        private ?string $instead = null,
        private ?string $name = null,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
    ) {}

    public function define(): array
    {
        return [new PhpStanRule(
            LoadedRelationRule::class,
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            tip: $this->instead,
        )];
    }
}
