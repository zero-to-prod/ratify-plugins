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
     * @param  string  $name  what an exemption calls it, as `KnownKeysRule:name`, and its identifier
     * @param  Selector  $of  the classes that are built from an array
     * @param  array<string, int>  $builders  what builds one, with the position of the array. `__construct` is `new`
     * @param  class-string|null  $attribute  what says where a property is read from
     * @param  string|null  $attributeProperty  the property of the attribute that holds the key, as text or a case. Required with an attribute
     * @param  bool  $orPropertyName  whether a property that the attribute says nothing of is read from its own name
     * @param  bool  $allowDynamic  whether a key that is only known when the code runs will do
     * @param  string|null  $tip  what to do instead
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     *
     * @throws InvalidArgumentException when nothing says where a key is from, or nothing builds, which would report nothing
     */
    public function __construct(
        private string $name,
        private Selector $of,
        private array $builders = ['from' => 0],
        private ?string $attribute = null,
        private ?string $attributeProperty = null,
        private bool $orPropertyName = true,
        private bool $allowDynamic = false,
        private ?string $tip = null,
        private ?array $in = null,
        private array $except = [],
        private array $mayMatchNothing = [],
    ) {
        $builders !== [] || throw new InvalidArgumentException("$name has no builders.");
        $attribute === null || $attributeProperty !== null || throw new InvalidArgumentException("$name has an attribute, and no attributeProperty.");
        $attribute !== null || $orPropertyName || throw new InvalidArgumentException("$name has no attribute, so a key is the name of a property.");
    }

    public function define(): array
    {
        return [new PhpStanRule(KnownKeysRule::class, [
            'of' => $this->of,
            'builders' => $this->builders,
            'attribute' => $this->attribute,
            'attributeProperty' => $this->attributeProperty,
            'orPropertyName' => $this->orPropertyName,
            'allowDynamic' => $this->allowDynamic,
        ], $this->name, $this->in, $this->except, tip: $this->tip, mayMatchNothing: $this->mayMatchNothing)];
    }
}
