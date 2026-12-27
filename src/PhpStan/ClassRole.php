<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use InvalidArgumentException;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\RatifyPlugins\Leaf;

/** The classes that the rules know by a name, such as `dataModel`. */
final readonly class ClassRole implements Contribution
{
    use Leaf;

    /** What a DataModel uses or extends, the client of an outside system, and what else leads out of the application. */
    private const array roles = ['dataModel', 'client', 'adapters', 'http', 'persistence'];

    /**
     * @param  string  $name  one of the roles
     * @param  list<string>  $classes
     *
     * @throws InvalidArgumentException when no rule asks for the role
     */
    public function __construct(public string $name, public array $classes)
    {
        in_array($name, self::roles, true) || throw new InvalidArgumentException("No rule asks for the role $name. There are ".implode(', ', self::roles).'.');
    }

    public function key(): string
    {
        return $this->name;
    }
}
