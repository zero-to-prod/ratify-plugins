<?php

namespace Zerotoprod\RatifyPlugins\Storage;

use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * What a store such as the session is reached through, and how its queries are written.
 *
 * @internal
 */
final readonly class Store
{
    /** The cases that key it, or null when any key will do. */
    public ?EnumCases $Keys;

    /** @var array<string, list<string>> the methods that a query begins with, by class. `new` is `__construct` */
    public array $begins;

    /** Whether a query goes on with what it begins with. With a facade it is one call. */
    public bool $chains;

    /** @var list<string> what a read may return besides DataModels and bool */
    public array $readReturns;

    /** @var list<string> */
    public array $writeReturns;

    /** @var list<string> what no query calls */
    public array $forbiddenMethods;

    /** @var list<string> */
    public array $facades;

    /** @var list<string> */
    public array $classes;

    /** @var list<string> */
    public array $functions;

    /** @var array<int|string, string|list<string>> every call that reaches it, as Call::isOneOf() takes them */
    public array $calls;

    /** @var array<string, list<string>> methods that write to the store without naming it, by class */
    public array $writers;

    /** @var list<string> */
    public array $readMethods;

    /** @var list<string> */
    public array $keyedMethods;

    /** @var list<string> */
    public array $keylessMethods;

    /**
     * @param  string  $name  the key of the entry, which messages, identifiers and the names of its layers begin with
     * @param  array{keyEnum?: ?string, keysChecked?: string, begins?: array<string, list<string>>, readReturns?: list<string>, writeReturns?: list<string>, forbiddenMethods?: list<string>, facades?: list<string>, classes?: list<string>, functions?: list<string>, accessors?: array<string, list<string>>, writers?: array<string, list<string>>, readMethods?: list<string>, keyedMethods?: list<string>, keylessMethods?: list<string>, ...}  $entry
     */
    public function __construct(public string $name, array $entry)
    {
        $this->Keys = isset($entry['keyEnum']) ? new EnumCases([$entry['keyEnum'] => null]) : null;
        $this->begins = $entry['begins'] ?? array_fill_keys($entry['facades'] ?? [], ['*']);
        $this->chains = isset($entry['begins']);
        $this->readReturns = $entry['readReturns'] ?? [];
        $this->writeReturns = $entry['writeReturns'] ?? ['void'];
        $this->forbiddenMethods = $entry['forbiddenMethods'] ?? [];
        $this->facades = $entry['facades'] ?? [];
        $this->classes = $entry['classes'] ?? [];
        $this->functions = $entry['functions'] ?? [];
        $this->calls = [...$this->functions, ...array_fill_keys([...$this->facades, ...$this->classes], ['*']), ...$entry['accessors'] ?? []];
        $this->writers = $entry['writers'] ?? [];
        $this->readMethods = $entry['readMethods'] ?? [];
        $this->keyedMethods = $entry['keyedMethods'] ?? [];
        $this->keylessMethods = $entry['keylessMethods'] ?? [];
    }

    /** @return array{string, string} its layers */
    public function layers(): array
    {
        return ["{$this->name}Read", "{$this->name}Write"];
    }

    /** What a query begins with, for a message: `Model::query() or new Model`, or `Session`. */
    public function describe(): string
    {
        $names = [];

        foreach ($this->begins as $class => $methods) {
            $class = Syntax::basename($class);
            array_push($names, ...array_map(fn (string $method): string => ['*' => $class, '__construct' => "new $class"][$method] ?? "$class::$method()", $methods));
        }

        return implode(' or ', $names);
    }
}
