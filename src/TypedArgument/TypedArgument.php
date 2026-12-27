<?php

namespace Zerotoprod\RatifyPlugins\TypedArgument;

use BackedEnum;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** What some calls are given is a class of some folders, or what is read from one, so that it has a declared shape. Register one for each kind of call. */
final readonly class TypedArgument implements Plugin
{
    /**
     * It is off in a project that has every layer of `from` among the `absentLayers` of PhpStan, as there is nothing to give instead.
     *
     * @param  string  $name  what an exemption calls it, as `TypedArgumentRule:name`, and its identifier unless it has another
     * @param  string  $message  what to do instead
     * @param  list<BackedEnum|string>  $from  where the class may be from, as folders or namespaces
     * @param  array<string, int|'values'|null|array<string, int|'values'|null>>  $calls  the position of the argument by function, and by class and method, as `[Route::class => ['get' => 0]]`. `new` is `__construct`, null is any argument, and `values` is what an array holds that is written first
     * @param  list<string>  $parameters  the names of the argument, for a call that gives it by name
     * @param  class-string|null  $attribute  what the class has to be marked with
     * @param  list<string>|null  $unwrap  the methods whose result may be given instead of the class, such as `toArray`. Anything that is read from it may be without them
     */
    public function __construct(
        private string $name,
        private string $message,
        private array $from,
        private array $calls,
        private array $parameters = [],
        private ?string $attribute = null,
        private ?array $unwrap = null,
        private ?string $identifier = null,
    ) {}

    public function plugins(): array
    {
        return [new PhpStanRule(TypedArgumentRule::class, [
            'message' => $this->message, 'from' => $this->from, 'calls' => $this->calls,
            ...array_filter(['parameters' => $this->parameters, 'attribute' => $this->attribute, 'unwrap' => $this->unwrap]),
        ], entry: $this->name, identifier: $this->identifier, needs: $this->from)];
    }
}
