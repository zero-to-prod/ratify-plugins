<?php

namespace Zerotoprod\RatifyPlugins\LiteralArgument;

use BackedEnum;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** What some calls are given is a case of an enum, and never a text that is written there. Register one for each kind of text. */
final readonly class LiteralArgument implements Plugin
{
    /**
     * @param  string  $name  what an exemption calls it, as `LiteralArgumentRule:name`, and its identifier
     * @param  string  $message  what to do instead, before the names of the enums: `Name the path with`
     * @param  array<class-string<BackedEnum>, string|null>  $enums  the method of each enum that gives its texts, or null for the value of the case. A text of one case is rewritten
     * @param  array<string, int|'values'|null|array<string, int|'values'|null>>  $calls  the position of the argument by function, and by class and method, as `[Route::class => ['get' => 0]]`. `new` is `__construct`, null is any argument, and `values` is what an array holds that is written first
     * @param  list<string>  $parameters  the names of the argument, for a call that gives it by name
     * @param  string|null  $text  a regular expression for the texts it is about, each of which may be part of a longer one. All of them without it
     */
    public function __construct(
        private string $name,
        private string $message,
        private array $enums,
        private array $calls,
        private array $parameters = [],
        private ?string $text = null,
    ) {}

    public function plugins(): array
    {
        return [new PhpStanRule(LiteralArgumentRule::class, [
            'message' => $this->message, 'enums' => $this->enums, 'calls' => $this->calls,
            ...array_filter(['parameters' => $this->parameters, 'text' => $this->text]),
        ], entry: $this->name)];
    }
}
