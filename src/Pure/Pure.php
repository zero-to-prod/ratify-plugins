<?php

namespace Zerotoprod\RatifyPlugins\Pure;

use BackedEnum;
use Closure;
use DateTimeInterface;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;
use SensitiveParameterValue;
use Throwable;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\Calls;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These classes use only what is known to be pure: the same input gives the same result, and nothing else changes. */
final readonly class Pure implements Preset
{
    /** Classes of PHP that are pure, or do nothing until something else uses them. */
    public const array pure = [
        Closure::class, DateTimeInterface::class, SensitiveParameterValue::class, ReflectionAttribute::class, ReflectionClass::class,
        ReflectionProperty::class, Throwable::class,
    ];

    /** Functions that reach outside or give another answer each time, and methods of any class that do. */
    public const array impure = [
        ...Calls::files, ...Calls::processes, ...Calls::clock, ...Calls::random,
        'header', 'setcookie', 'sleep', 'usleep',
        '*' => ['now', 'today', 'random', 'uuid', 'uuid7', 'ulid', 'orderedUuid', 'password'],
    ];

    /**
     * @param  Selector  $of  the classes held pure, which may use each other
     * @param  list<BackedEnum|string>  $pure  what else they may use: classes, each with those that extend it, places, and functions of packages and the project. Any other is reported
     * @param  array<int|string, mixed>  $impure  what is reported after all, as `calls`. The key `*` is any class
     * @param  list<BackedEnum|string>  $except  places it is not about, such as the trait or base class of the classes held pure
     * @param  string|null  $tip  what to do instead
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     */
    public function __construct(
        private Selector $of,
        private array $pure = self::pure,
        private array $impure = self::impure,
        private array $except = [],
        private ?string $tip = null,
        private ?array $in = null,
        private array $mayMatchNothing = [],
    ) {}

    public function define(): array
    {
        return [new PhpStanRule(PureRule::class, [
            'of' => $this->of,
            'pure' => $this->pure,
            'impure' => $this->impure,
            'mayMatchNothing' => $this->mayMatchNothing,
        ], in: $this->in, except: $this->except, tip: $this->tip, mayMatchNothing: $this->mayMatchNothing, mustExist: CallList::places($this->impure, $this->mayMatchNothing))];
    }
}
