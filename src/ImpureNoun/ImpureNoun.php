<?php

namespace Zerotoprod\RatifyPlugins\ImpureNoun;

use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Illuminate\Support\ViewErrorBag;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;
use SensitiveParameterValue;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Throwable;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\Functions;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/**
 * A DataModel, a value, a rule and a mapper do no I/O, and do not read the clock, the configuration or the container.
 *
 * Each argument adds to what is listed here, as leaving one of these out would report what is pure, or miss what is not.
 */
final readonly class ImpureNoun implements Plugin
{
    private const array pureLayers = ['values', 'rules', 'mappers'];

    private const array pureClasses = [
        Arr::class, Closure::class, Collection::class, MessageBag::class, ViewErrorBag::class, Str::class, Stringable::class, ValidationRule::class,
        HeaderUtils::class, DateTimeInterface::class, SensitiveParameterValue::class, ReflectionAttribute::class, ReflectionClass::class,
        ReflectionProperty::class, Throwable::class,
    ];

    private const array impureMethods = ['now', 'today', 'random', 'uuid', 'uuid7', 'ulid', 'orderedUuid', 'password'];

    private const array impureFunctions = [
        ...Functions::io, 'header', 'setcookie', 'sleep', 'usleep',
        'time', 'microtime', 'hrtime', 'date', 'gmdate', 'idate', 'getdate', 'localtime', 'mktime', 'gmmktime', 'strtotime', 'date_create', 'date_create_immutable',
        'rand', 'mt_rand', 'random_int', 'random_bytes', 'uniqid', 'shuffle', 'str_shuffle', 'array_rand',
    ];

    private const array pureHelpers = ['collect', 'class_basename', 'data_get', 'value', 'filled', 'blank'];

    /**
     * The role `dataModel`, which the plugin DataModels brings, is optional. Without it only the layers are held pure, and no DataModel outside them.
     *
     * @param  list<class-string>  $alsoPure  classes that are as pure, or do nothing until something else uses them
     * @param  list<BackedEnum|string>  $alsoPureLayers  folders or namespaces that are held as pure as a value
     * @param  list<string>  $alsoPureHelpers  functions of packages and the project that are pure. Any other one is not
     * @param  list<string>  $alsoImpureMethods  that are not pure on any class
     * @param  list<string>  $alsoImpureFunctions  of PHP itself that reach outside. Any other one is pure
     * @param  string|null  $tip  what to do instead
     */
    public function __construct(
        private array $alsoPure = [],
        private array $alsoPureLayers = [],
        private array $alsoPureHelpers = [],
        private array $alsoImpureMethods = [],
        private array $alsoImpureFunctions = [],
        private ?string $tip = null,
    ) {}

    public function plugins(): array
    {
        return [new PhpStanRule(ImpureNounRule::class, [
            'pureLayers' => [...self::pureLayers, ...$this->alsoPureLayers],
            'pureClasses' => [...self::pureClasses, ...$this->alsoPure],
            'impureMethods' => [...self::impureMethods, ...$this->alsoImpureMethods],
            'impureFunctions' => [...self::impureFunctions, ...$this->alsoImpureFunctions],
            'pureHelpers' => [...self::pureHelpers, ...$this->alsoPureHelpers],
        ], tip: $this->tip, needs: ['calls', ...self::pureLayers, ...$this->alsoPureLayers])];
    }
}
