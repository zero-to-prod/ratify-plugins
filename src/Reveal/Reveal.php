<?php

namespace Zerotoprod\RatifyPlugins\Reveal;

use BackedEnum;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A sensitive value is opened only where it is sent or stored. */
final readonly class Reveal implements Plugin
{
    /** The layers that send or store, where any of them may be opened. */
    private const array except = ['values', 'integrations', 'casts'];

    /**
     * It is off in a project that has `values` among the `absentLayers` of PhpStan, as a value is sensitive only in that layer.
     *
     * @param  array<class-string, list<BackedEnum|string>>  $alsoAllowedIn  where else, as folders or namespaces, by the class of the value
     * @param  string  $method  what opens a sensitive value
     */
    public function __construct(private array $alsoAllowedIn = [], private string $method = 'reveal') {}

    public function plugins(): array
    {
        return [new PhpStanRule(RevealRule::class, ['method' => $this->method, 'allowedIn' => $this->alsoAllowedIn], except: self::except, needs: ['values'])];
    }
}
