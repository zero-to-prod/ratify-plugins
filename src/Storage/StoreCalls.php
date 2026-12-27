<?php

namespace Zerotoprod\RatifyPlugins\Storage;

use InvalidArgumentException;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Call;

/**
 * What the rules about stores ask of a call: whether it reaches the store, writes to it, and is keyed by its enum.
 *
 * @internal
 */
final readonly class StoreCalls
{
    /** @var array<string, Store> */
    public array $stores;

    /**
     * @param  array<string, array{keyEnum?: ?string, begins?: array<string, list<string>>, facades?: list<string>, classes?: list<string>, accessors?: array<string, list<string>>, writers?: array<string, list<string>>, ...}>  $stores
     * @param  list<string>  $optional  classes that may be missing, as those of a package that is not installed
     *
     * @throws InvalidArgumentException when the enum of the keys cannot be used, or a class does not exist, as what reaches the store through it would not be seen
     */
    public function __construct(ReflectionProvider $ReflectionProvider, array $stores, array $optional = [])
    {
        $configured = [];

        foreach ($stores as $name => $entry) {
            $classes = [...$entry['facades'] ?? [], ...$entry['classes'] ?? [], ...array_keys([...$entry['begins'] ?? [], ...$entry['accessors'] ?? [], ...$entry['writers'] ?? []])];

            foreach (array_diff($classes, $optional) as $class) {
                if (! $ReflectionProvider->hasClass($class)) {
                    throw new InvalidArgumentException("The store $name names $class, which does not exist.");
                }
            }

            $configured[$name] = new Store($name, $entry);
        }

        $this->stores = $configured;
    }

    /** Whether the call reaches the store. One made on what already reached it does not, as it was reported there. */
    public function reaches(Store $Store, Expr $Expr, Scope $Scope): bool
    {
        $Call = Call::of($Expr, $Scope);

        return $Call?->isOneOf($Store->calls) === true && ! ($Call->on instanceof Expr && $this->reaches($Store, $Call->on, $Scope));
    }

    /** Whether the call is made on the store itself, or is one of its function, such as session(). */
    public function isOn(Store $Store, Call $Call): bool
    {
        return $Call->isOneOf($Store->functions) || ! $Call->Node instanceof Expr\New_ && $Call->isOn(...$Store->facades, ...$Store->classes);
    }

    /** Whether the expression is where a query of the store begins, such as Model::query() or a method of the facade. */
    public function isBegun(Store $Store, Expr $Expr, Scope $Scope): bool
    {
        return ($Expr instanceof Expr\StaticCall || $Expr instanceof Expr\New_) && Call::of($Expr, $Scope)?->isOneOf($Store->begins) === true;
    }
}
