<?php

namespace Zerotoprod\RatifyPlugins\Laravel\BranchLog;

use BackedEnum;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/**
 * Every branch of an if, elseif or else starts with a log, so the trace says which way the code went.
 */
final readonly class BranchLog implements Preset
{
    /** The methods of a logger that write a line. */
    private const array levels = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug', 'log'];

    /**
     * @param  list<BackedEnum|string>  $in  the places it is about, as namespaces, classes or paths
     * @param  string|null  $instead  what to do instead, as a tip under each message
     * @param  string|null  $name  what an exemption calls it, as `BranchLogRule:name`, and its identifier
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     * @param  array<int|string, mixed>|null  $calls  the calls that count as a log, as CallList takes them. The logger helper, the Log facade and the level methods without it
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when the calls have none, which would report every branch
     */
    public function __construct(
        private array $in,
        private ?string $instead = null,
        private ?string $name = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private ?array $calls = null,
        private ?string $identifier = null,
    ) {
        CallList::assertLists($this->calls ?? self::defaultCalls(), $this->name ?? 'BranchLog');
    }

    public function define(): array
    {
        return [new PhpStanRule(
            BranchLogRule::class,
            [
                'calls' => $this->calls ?? self::defaultCalls(),
                'mayMatchNothing' => $this->mayMatchNothing,
            ],
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
            tip: $this->instead,
        )];
    }

    /** @return array<int|string, mixed> */
    private static function defaultCalls(): array
    {
        return [
            'logger' => null,
            Log::class => self::levels,
            '*' => self::levels,
        ];
    }
}
