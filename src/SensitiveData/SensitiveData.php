<?php

namespace Zerotoprod\RatifyPlugins\SensitiveData;

use BackedEnum;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectations\NotUse;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Zerotoprod\RatifyPlugins\Reveal\Reveal;

/** What is sensitive is a value of its own, which is opened only where it is sent or stored, and a secret is never given to the browser. */
final readonly class SensitiveData implements Preset
{
    /**
     * @param  string  $names  a regular expression for the names of what is sensitive
     * @param  string  $message  what to take for them
     * @param  list<class-string>  $secrets  the values that are never in what is sent
     * @param  list<BackedEnum|string>  $sent  the folders of what the browser is given, where all that may be is a string
     * @param  array<class-string, list<string>>  $allowed  names that a class may have after all
     * @param  array<class-string, list<BackedEnum|string>>  $alsoRevealedIn  where else a value is opened, by its class
     */
    public function __construct(
        private string $names,
        private string $message,
        private array $secrets,
        private array $sent,
        private array $allowed = [],
        private array $alsoRevealedIn = [],
    ) {}

    public function define(): array
    {
        return [
            new Reveal(alsoAllowedIn: $this->alsoRevealedIn),
            new ForbiddenType('sensitiveString', types: ['string'], message: $this->message, names: $this->names, in: ['app'], except: ['values', ...$this->sent], allowed: $this->allowed),
            new EveryClass(new In(...$this->sent), must: [new NotUse($this->secrets)], because: 'A secret is never given to the browser.', name: 'sensitiveData', mayMatchNothing: true),
        ];
    }
}
