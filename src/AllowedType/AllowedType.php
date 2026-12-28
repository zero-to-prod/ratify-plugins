<?php

namespace Zerotoprod\RatifyPlugins\AllowedType;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A declaration uses only these types. Register one for each reason. */
final readonly class AllowedType implements Preset
{
    /** What of a method is checked. */
    private const array targets = ['parameter', 'return'];

    /**
     * @param  string  $name  what an exemption calls it, as `AllowedTypeRule:name`, and its identifier
     * @param  list<string>  $builtIn  `scalar`, `bool`, `int`, `float`, `string`, `null` or `void`, and each with `[]` for a list of them
     * @param  Selector|null  $classes  the classes that will do
     * @param  string  $message  what to declare instead
     * @param  list<string>  $targets  some of the targets
     * @param  bool  $lists  whether a list of $classes will do
     * @param  list<string>  $methods  the methods that are checked, as those of `calls`
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     *
     * @throws InvalidArgumentException when the targets are none, or not of those, or nothing would pass
     */
    public function __construct(
        private string $name,
        private array $builtIn,
        private ?Selector $classes,
        private string $message,
        private array $targets = self::targets,
        private bool $lists = false,
        private array $methods = ['*', '!__construct'],
        private ?array $in = null,
        private array $except = [],
        private array $mayMatchNothing = [],
    ) {
        $targets !== [] && array_diff($targets, self::targets) === []
            || throw new InvalidArgumentException("The targets of $name are ".implode(', ', $targets).'. Give some of '.implode(', ', self::targets).'.');
        $builtIn !== [] || $classes !== null || throw new InvalidArgumentException("$name allows no type.");
        array_any($methods, fn (string $method): bool => ! str_starts_with($method, '!')) || throw new InvalidArgumentException("$name checks no method.");
    }

    public function define(): array
    {
        return [new PhpStanRule(AllowedTypeRule::class, [
            'builtIn' => $this->builtIn,
            'classes' => $this->classes,
            'message' => $this->message,
            'targets' => $this->targets,
            'lists' => $this->lists,
            'methods' => $this->methods,
        ], $this->name, $this->in, $this->except, mayMatchNothing: $this->mayMatchNothing)];
    }
}
