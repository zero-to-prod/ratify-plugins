<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenType;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A parameter, property or result is not declared with one of these types, always or when it has one of these names. Register one for each reason. */
final readonly class ForbiddenType implements Plugin
{
    /** What may be declared. A promoted parameter is both of the first two. */
    private const array targets = ['parameter', 'property', 'return'];

    /**
     * @param  string  $name  what an exemption calls it, as `ForbiddenTypeRule:name`, and its identifier
     * @param  non-empty-list<string>  $types  built-in types in lower case, or classes, each with those that extend it
     * @param  string  $message  what to declare instead
     * @param  list<string>  $targets  some of the targets
     * @param  string|null  $names  a regular expression for the names it is about, which are of functions for a result. All of them without it
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as folders, namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  array<class-string, list<string>>  $allowed  names that a class may have after all
     *
     * @throws InvalidArgumentException when the targets are none, or not of those, which would report less without an error
     */
    public function __construct(
        private string $name,
        private array $types,
        private string $message,
        private array $targets = ['parameter', 'property'],
        private ?string $names = null,
        private ?array $in = null,
        private array $except = [],
        private array $allowed = [],
    ) {
        $targets !== [] && array_diff($targets, self::targets) === []
            || throw new InvalidArgumentException("The targets of $name are ".implode(', ', $targets).'. Give some of '.implode(', ', self::targets).'.');
    }

    public function plugins(): array
    {
        return [new PhpStanRule(ForbiddenTypeRule::class, [
            'types' => $this->types, 'message' => $this->message, 'targets' => $this->targets,
            ...array_filter(['names' => $this->names, 'allowed' => $this->allowed]),
        ], $this->name, $this->in, $this->except)];
    }
}
