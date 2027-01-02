<?php

namespace Zerotoprod\RatifyPlugins\KnownKeys;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** An array written for a builder has no key that it ignores. */
final readonly class KnownKeys implements Preset
{
    /**
     * @param  Selector  $of  the classes that are built from an array
     * @param  string|null  $instead  what to do instead
     * @param  string|null  $name  what an exemption calls it, as `KnownKeysRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  array<string, int>  $builders  what builds one, with the position of the array. `__construct` is `new`
     * @param  class-string|null  $attribute  what says where a property is read from
     * @param  string|null  $attributeProperty  the property of the attribute that holds the key, as text or a case. Required with an attribute
     * @param  bool  $orPropertyName  whether a property that the attribute says nothing of is read from its own name
     * @param  bool  $allowDynamic  whether a key that is only known when the code runs will do
     *
     * @throws InvalidArgumentException when nothing says where a key is from, or nothing builds, which would report nothing
     */
    public function __construct(
        private Selector $of,
        private ?string $instead = null,
        private ?string $name = null,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $builders = ['from' => 0],
        private ?string $attribute = null,
        private ?string $attributeProperty = null,
        private bool $orPropertyName = true,
        private bool $allowDynamic = false,
    ) {
        $about = $name ?? 'KnownKeys';
        $builders !== [] || throw new InvalidArgumentException("$about has no builders.");
        $attribute === null || $attributeProperty !== null || throw new InvalidArgumentException("$about has an attribute, and no attributeProperty.");
        $attribute !== null || $orPropertyName || throw new InvalidArgumentException("$about has no attribute, so a key is the name of a property.");
    }

    public function define(): array
    {
        return [new PhpStanRule(
            KnownKeysRule::class,
            [
                'of' => $this->of,
                'builders' => $this->builders,
                'attribute' => $this->attribute,
                'attributeProperty' => $this->attributeProperty,
                'orPropertyName' => $this->orPropertyName,
                'allowDynamic' => $this->allowDynamic,
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            tip: $this->instead,
        )];
    }
}
