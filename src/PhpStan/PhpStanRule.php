<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use InvalidArgumentException;
use JsonSerializable;
use PhpParser\Node;
use Zerotoprod\Ratify\Exclusion;
use Zerotoprod\Ratify\Name;
use Zerotoprod\Ratify\NamesPlaces;

/** A check that is on, where it applies, and what its errors say. A folder is given by its case, and becomes the name of its layer. */
final readonly class PhpStanRule implements JsonSerializable, NamesPlaces
{
    /**
     * @param  class-string<FileCheck|NodeCheck<covariant Node>>  $class
     * @param  array<string, mixed>  $options  the arguments of its constructor, by name
     * @param  string|null  $entry  the name of this one, for a check that is on more than once. An exemption may give it as `Rule:entry`, and it is the identifier unless there is another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as folders, namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  string|null  $identifier  that of its errors. Without it that is the entry, or the class without `Rule`, as `reveal` for RevealRule
     * @param  list<BackedEnum|string>  $needs  the layers that its check asks for itself, beside those of `in` and `except`. What is no layer is left out
     * @param  string|null  $tip  a line of advice under the message
     * @param  list<BackedEnum|string>  $mustExist  layers, or namespaces of the project, without which it would report nothing
     *
     * @throws InvalidArgumentException when it is about nowhere, which would report nothing without an error
     */
    public function __construct(
        public string $class,
        public array $options = [],
        public ?string $entry = null,
        public ?array $in = null,
        public array $except = [],
        public ?string $identifier = null,
        public ?string $tip = null,
        public array $needs = [],
        public array $mustExist = [],
    ) {
        $in !== [] || throw new InvalidArgumentException("{$this->key()} is about nowhere. Name a place in `in`, or leave it out for everywhere.");
    }

    public function key(): string
    {
        return $this->entry === null ? $this->class : "$this->class:$this->entry";
    }

    /** @return list<string> the namespaces, classes and paths of `in` and `mustExist`, for ratify to say which are not there */
    public function places(): array
    {
        return self::named([...$this->in ?? [], ...$this->mustExist]);
    }

    /**
     * Without layers, which PhpStan checks, `**`, which ratify does not know, and whole paths, which it does not look for.
     *
     * @param  list<BackedEnum|string>  $places
     * @return list<string>
     */
    private static function named(array $places): array
    {
        $named = array_filter(
            $places,
            fn (BackedEnum|string $place): bool => ! is_string($place) || ! (Places::isLayer($place) || str_contains($place, '**') || str_starts_with($place, '/')),
        );

        // Ratify reads a `<Name>` in a namespace, and not in a path.
        return array_map(
            fn (string $place): string => str_contains($place, '/') ? (string) preg_replace('/<\w+>/', '*', $place) : $place,
            Name::all($named),
        );
    }

    /** @return list<string> the layers that it asks for by name, which the project has or says it has not */
    public function layers(): array
    {
        return array_values(array_unique(array_filter(
            [...$this->in ?? [], ...$this->except, ...$this->needs, ...$this->mustExist],
            fn (BackedEnum|string $place): bool => is_string($place) && Places::isLayer($place),
        )));
    }

    /** @return array<string, mixed> all that is given, for the definition as JSON */
    public function settings(): array
    {
        return [...array_filter(['tip' => $this->tip, 'in' => $this->in, 'except' => $this->except, 'identifier' => $this->identifier]), ...$this->options];
    }

    /** @return array<string, mixed> what it says, with what it leaves out as that, so that leaving out more shows as weaker */
    public function jsonSerialize(): array
    {
        return [...$this->settings(), 'except' => new Exclusion($this->except), 'needs' => $this->needs, 'mustExist' => $this->mustExist];
    }
}
