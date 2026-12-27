<?php

namespace Zerotoprod\RatifyPlugins\ApiCall;

use BackedEnum;
use Psr\Http\Message\StreamInterface;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\ClassRole;
use Zerotoprod\RatifyPlugins\PhpStan\LayerRole;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/**
 * A call is a class that sends one request to an outside system. Other rules know calls and clients by what is given here.
 *
 * What else a call may name, such as no other call and nothing from the container, is for the `UseOnly` and `BeUsedOnlyBy` of its folder to say.
 */
final readonly class ApiCall implements Preset
{
    /**
     * The role `dataModel`, which the plugin DataModels brings, is optional. Without it, what a call takes and returns is not checked.
     *
     * @param  list<BackedEnum>  $calls  the folders of the calls
     * @param  list<string>  $clients  the clients of the outside systems, with the `<Name>`s of those folders
     * @param  string  $method  the one method of a call
     * @param  list<class-string>  $dependencies  classes its constructor may take beside the client. Using one is not a request
     * @param  list<class-string>  $results  classes it may return beside a DataModel, for a project where it is not this one
     * @param  string|null  $tip  what to do instead
     */
    public function __construct(
        private array $calls,
        private array $clients,
        private string $method = '__invoke',
        private array $dependencies = [],
        private array $results = [StreamInterface::class],
        private ?string $tip = null,
    ) {}

    public function define(): array
    {
        return [
            new LayerRole('calls', $this->calls),
            new ClassRole('client', $this->clients),
            new PhpStanRule(ApiCallRule::class, [
                'method' => $this->method,
                'dependencies' => $this->dependencies,
                'results' => $this->results,
            ], in: ['calls'], tip: $this->tip, needs: ['values']),
        ];
    }
}
