<?php

namespace Zerotoprod\RatifyPlugins\InlineDecision;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Actions and controllers branch on answers, and leave working them out to a class that decides. */
final readonly class InlineDecision implements Plugin
{
    /** Functions that branch on their first argument. */
    private const array branching = ['abort_if', 'abort_unless', 'throw_if', 'throw_unless'];

    /** Classes whose methods work out an answer from plain data, as a function does. */
    private const array computing = [DateTimeInterface::class, Str::class, Stringable::class];

    /**
     * @param  string|null  $tip  what to ask instead
     * @param  list<BackedEnum|string>  $in  where decisions are not made, for a project where it is not these layers
     * @param  list<string>  $allowedFunctions  that only ask, such as is_null
     * @param  list<string>  $alsoBranching  more functions that branch on their first argument
     * @param  list<class-string>  $alsoComputing  more classes whose methods work out an answer
     */
    public function __construct(
        private ?string $tip = null,
        private array $in = ['actions', 'controllers'],
        private array $allowedFunctions = [],
        private array $alsoBranching = [],
        private array $alsoComputing = [],
    ) {}

    public function plugins(): array
    {
        return [new PhpStanRule(InlineDecisionRule::class, [
            'branching' => [...self::branching, ...$this->alsoBranching],
            'computing' => [...self::computing, ...$this->alsoComputing],
            'allowedFunctions' => $this->allowedFunctions,
        ], in: $this->in, tip: $this->tip)];
    }
}
