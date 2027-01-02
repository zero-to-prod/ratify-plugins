<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use Closure;
use InvalidArgumentException;
use JsonSerializable;
use PhpParser\Node;
use Zerotoprod\Ratify\Exclusion;
use Zerotoprod\Ratify\Name;
use Zerotoprod\Ratify\NamesPlaces;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\Ratify\Selectors\HavingAttribute;
use Zerotoprod\Ratify\SelectsClasses;

/** A check that is on, where it applies, and what its errors say. A folder may be given by the case of an enum, which stands for its value. */
final readonly class PhpStanRule implements JsonSerializable, NamesPlaces, SelectsClasses
{
    /**
     * @param  class-string<FileCheck|NodeCheck<covariant Node>>  $class
     * @param  array<string, mixed>  $options  the arguments of its constructor, by name. A Selector in it reaches the check as a ClassMatcher
     * @param  string|null  $name  what an exemption calls this one, as `Rule:name`, when the check is on more than once. It is the identifier unless there is another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string|HavingAttribute>  $except  places it is not about, and the classes that have an attribute are not about
     * @param  list<BackedEnum|string>  $owners  places it is not about because they own what it forbids. Unlike `except`, none of them is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     * @param  string|null  $identifier  that of its errors. Without it that is the name, or the class without `Rule`, as `loadedRelation` for LoadedRelationRule
     * @param  string|null  $tip  a line of advice under the message
     * @param  list<BackedEnum|string>  $mustExist  places beside those of `in`, such as the keys of `calls`, without which it would report nothing
     *
     * @throws InvalidArgumentException when it is about nowhere, which would report nothing without an error, or a place has `**`
     */
    public function __construct(
        public string $class,
        public array $options = [],
        public ?string $name = null,
        public ?array $in = null,
        public array $except = [],
        public array $owners = [],
        public array $mayMatchNothing = [],
        public ?string $identifier = null,
        public ?string $tip = null,
        public array $mustExist = [],
    ) {
        $in !== [] || throw new InvalidArgumentException("{$this->key()} is about nowhere. Name a place in `in`, or leave it out for everywhere.");

        foreach ([...$in ?? [], ...$this->exceptNames(), ...$owners, ...$mustExist] as $place) {
            $name = $place instanceof BackedEnum ? (string) $place->value : $place;
            str_contains($name, '**') && throw new InvalidArgumentException("{$this->key()} has $name. ".Places::anyDepth);
        }
    }

    public function key(): string
    {
        return $this->name === null ? $this->class : "$this->class:$this->name";
    }

    /** @return list<string> the namespaces, classes and paths of `in`, `except`, `owners` and `mustExist`, for ratify to say which are not there */
    public function places(): array
    {
        return self::named([...$this->in ?? [], ...$this->exceptNames(), ...$this->owners, ...$this->mustExist], $this->mayMatchNothing);
    }

    /** @return list<BackedEnum|string> the places of `except`, without its selectors */
    public function exceptNames(): array
    {
        return array_values(array_filter($this->except, fn (mixed $place): bool => ! $place instanceof HavingAttribute));
    }

    /** @return list<HavingAttribute> the selectors of `except`: the classes that have the attribute are not about */
    public function exceptSelectors(): array
    {
        return array_values(array_filter($this->except, fn (mixed $place): bool => $place instanceof HavingAttribute));
    }

    /**
     * The places the rule is about. One that is not there leaves the rule with nothing to report, which PHPStan refuses. An `except`
     * that is not there only excludes nothing, and ratify reports it.
     *
     * @return list<string>
     */
    public function subjectPlaces(): array
    {
        return self::named([...$this->in ?? [], ...$this->mustExist], $this->mayMatchNothing);
    }

    /**
     * @param  list<BackedEnum|string>  $places
     * @param  list<BackedEnum|string>  $mayMatchNothing
     * @return list<string>
     */
    private static function named(array $places, array $mayMatchNothing): array
    {
        $named = array_diff(Name::all($places), Name::all($mayMatchNothing));

        // Ratify reads a `<Name>` in a namespace, and not in a path, and does not look for a whole path.
        return array_values(array_map(
            fn (string $place): string => str_contains($place, '/') ? (string) preg_replace('/<\w+>/', '*', $place) : $place,
            array_filter($named, fn (string $place): bool => ! str_starts_with($place, '/')),
        ));
    }

    /** @return list<Selector> those among its options */
    public function selectors(): array
    {
        $selectors = [];
        $options = $this->options;
        array_walk_recursive($options, function (mixed $value) use (&$selectors): void {
            if ($value instanceof Selector) {
                $selectors[] = $value;
            }
        });

        return $selectors;
    }

    /** @return array<string, mixed> all that is given, for the definition as JSON */
    public function settings(): array
    {
        // Owners are a plain list, not an Exclusion, so that adding one does not read as an exception.
        return [...array_filter(['tip' => $this->tip, 'in' => $this->in, 'owners' => $this->owners, 'except' => $this->exceptAsText(), 'identifier' => $this->identifier]), ...$this->options];
    }

    /** @return array<string, mixed> what it says, with what it leaves out as that, so that leaving out more shows as weaker */
    public function jsonSerialize(): array
    {
        return [...$this->settings(), 'except' => new Exclusion($this->exceptAsText()), 'mayMatchNothing' => new Exclusion($this->mayMatchNothing), 'mustExist' => $this->mustExist];
    }

    /**
     * The places of `except`, and each selector as its text, so that a change to either shows in the definition.
     *
     * @return list<BackedEnum|string>
     */
    private function exceptAsText(): array
    {
        return [...$this->exceptNames(), ...array_map(self::attributeText(...), $this->exceptSelectors())];
    }

    /** What a selector of `except` is called where it has no class, and in the definition: the attribute it names. */
    public static function attributeText(HavingAttribute $HavingAttribute): string
    {
        return 'attribute:'.implode(',', Closure::bind(fn (): array => $this->names, $HavingAttribute, HavingAttribute::class)());
    }
}
