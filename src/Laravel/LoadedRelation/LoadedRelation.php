<?php

namespace Zerotoprod\RatifyPlugins\Laravel\LoadedRelation;

use BackedEnum;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A relation is not read as a property, which queries the database when it was not loaded. */
final readonly class LoadedRelation implements Preset
{
    /**
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about, such as those of the queries
     * @param  string|null  $tip  what to do instead
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     */
    public function __construct(private ?array $in = null, private array $except = [], private ?string $tip = null, private array $mayMatchNothing = []) {}

    public function define(): array
    {
        return [new PhpStanRule(LoadedRelationRule::class, in: $this->in, except: $this->except, tip: $this->tip, mayMatchNothing: $this->mayMatchNothing)];
    }
}
