<?php

namespace Zerotoprod\RatifyPlugins\SourceKey;

use InvalidArgumentException;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Each key that a DataModel is built from is one that a property of it is read from, as any other is ignored without an error. */
final readonly class SourceKey implements Plugin
{
    /** What builds a DataModel from an array. */
    private const array methods = ['from'];

    /** Where the keys are: in the attribute alone, or in the name of a property that it says nothing of. */
    private const array origins = ['attribute', 'property'];

    /** What is done with a key that is only known when the code runs. */
    private const array dynamic = ['report', 'allow'];

    /**
     * It needs the role `dataModel`, which the plugin DataModels brings, and is refused without it when it is on.
     *
     * @param  class-string|null  $attribute  what says where a property is read from. Nothing is reported without it, unless the keys are from the property
     * @param  string  $attributeProperty  the property of the attribute that holds the key, as text or a case
     * @param  string  $keysFrom  one of the origins
     * @param  string  $dynamicKeys  report or allow
     * @param  list<string>  $alsoMethods  more methods that build one from an array
     * @param  string|null  $tip  what to do instead
     *
     * @throws InvalidArgumentException when it is told something else, which would change what is reported without an error
     */
    public function __construct(
        private ?string $attribute = null,
        private string $attributeProperty = 'source',
        private string $keysFrom = 'attribute',
        private string $dynamicKeys = 'report',
        private array $alsoMethods = [],
        private ?string $tip = null,
    ) {
        in_array($keysFrom, self::origins, true) || throw new InvalidArgumentException("keysFrom is $keysFrom, which is none of ".implode(', ', self::origins).'.');
        in_array($dynamicKeys, self::dynamic, true) || throw new InvalidArgumentException("dynamicKeys is $dynamicKeys, which is none of ".implode(', ', self::dynamic).'.');
    }

    public function plugins(): array
    {
        return [new PhpStanRule(SourceKeyRule::class, [
            'methods' => [...self::methods, ...$this->alsoMethods],
            'attribute' => $this->attribute,
            'attributeProperty' => $this->attributeProperty,
            'keysFrom' => $this->keysFrom,
            'dynamicKeys' => $this->dynamicKeys,
        ], tip: $this->tip, needs: ['app'])];
    }
}
