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
     * @param  string|null  $instead  what to do instead
     * @param  string|null  $name  what an exemption calls it, as `PureRule:name`, and its identifier
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about, such as the trait or base class of the classes held pure
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     * @param  list<BackedEnum|string>  $mayUse  what else they may use: classes, each with those that extend it, places, and functions of packages and the project. Any other is reported
     * @param  array<int|string, mixed>  $mustNotUse  what is reported after all, as `calls`. The key `*` is any class
     */
    public function __construct(
        private Selector $of,
        private ?string $instead = null,
        private ?string $name = null,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $mayUse = self::pure,
        private array $mustNotUse = self::impure,
    ) {}

    public function define(): array
    {
        return [new PhpStanRule(
            PureRule::class,
            [
                'of' => $this->of,
                'mayUse' => $this->mayUse,
                'mustNotUse' => $this->mustNotUse,
                'mayMatchNothing' => $this->mayMatchNothing,
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            tip: $this->instead,
            mustExist: CallList::places($this->mustNotUse, $this->mayMatchNothing),
        )];
    }
}
