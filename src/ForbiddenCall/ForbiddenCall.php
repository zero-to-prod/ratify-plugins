<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCall;

use BackedEnum;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Functions and methods that are not called. Register one for each reason. */
final readonly class ForbiddenCall implements Plugin
{
    /**
     * @param  string  $name  what an exemption calls it, as `ForbiddenCallRule:name`, and its identifier unless it has another
     * @param  non-empty-array<int|class-string, string|list<string>>  $calls  functions, and by class the methods, as `['validator', Validator::class => ['*', '!extend']]`. `new` is `__construct`, which `*` leaves out
     * @param  string  $message  what to do instead
     * @param  int  $minArguments  a call with fewer is allowed
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as folders, namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     */
    public function __construct(
        private string $name,
        private array $calls,
        private string $message,
        private int $minArguments = 0,
        private ?array $in = null,
        private array $except = [],
        private ?string $identifier = null,
    ) {}

    public function plugins(): array
    {
        return [new PhpStanRule(
            ForbiddenCallRule::class,
            ['calls' => $this->calls, 'message' => $this->message, 'minArguments' => $this->minArguments],
            $this->name,
            $this->in,
            $this->except,
            $this->identifier,
        )];
    }
}
