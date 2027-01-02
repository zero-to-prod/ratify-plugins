<?php

namespace Zerotoprod\RatifyPlugins\AllowedType;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\PhpStan\BuiltIn;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A declaration uses only these types. Register one for each reason. */
final readonly class AllowedType implements Preset
{
    /** What of a method is checked. */
    private const array targets = ['parameter', 'return'];

    /**
     * @param  list<string|Selector>  $types  `scalar`, `bool`, `int`, `float`, `string`, `null` or `void`, and each with `[]` for a list of them, or the classes that will do
     * @param  string  $instead  what to declare instead
     * @param  string  $name  what an exemption calls it, as `AllowedTypeRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  list<string>  $targets  some of the targets
     * @param  bool  $lists  whether a list of each of the classes will do
     * @param  list<string>  $methods  the methods that are checked, as those of `calls`
     *
     * @throws InvalidArgumentException when the targets are none, or not of those, or nothing would pass
     */
    public function __construct(
        private array $types,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $targets = self::targets,
        private bool $lists = false,
        private array $methods = ['*', '!__construct'],
    ) {
        $targets !== [] && array_diff($targets, self::targets) === []
            || throw new InvalidArgumentException("The targets of $name are ".implode(', ', $targets).'. Give some of '.implode(', ', self::targets).'.');
        $types !== [] || throw new InvalidArgumentException("$name allows no type.");
        foreach ($types as $type) {
            is_string($type) && BuiltIn::assert((string) preg_replace('/\[\]$/', '', $type));
        }
        array_any($methods, fn (string $method): bool => ! str_starts_with($method, '!')) || throw new InvalidArgumentException("$name checks no method.");
    }

    public function define(): array
    {
        return [new PhpStanRule(AllowedTypeRule::class, [
            'types' => $this->types,
            'instead' => $this->instead,
            'targets' => $this->targets,
            'lists' => $this->lists,
            'methods' => $this->methods,
        ], name: $this->name, in: $this->in, except: $this->except, owners: $this->owners, mayMatchNothing: $this->mayMatchNothing)];
    }
}
