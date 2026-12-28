<?php

namespace Zerotoprod\RatifyPlugins\Laravel\Routes;

use BackedEnum;
use Illuminate\Contracts\Routing\Registrar;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\Route as RouteFacade;
use InvalidArgumentException;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\EveryArgument\BeCaseOf;
use Zerotoprod\RatifyPlugins\EveryArgument\BeClassName;
use Zerotoprod\RatifyPlugins\EveryArgument\BeWrittenAs;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\EveryArgument\NotBeText;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\Laravel\Calls;

/** Every path is a case of an enum, wherever it is registered, requested or matched, and a route is registered with one and a controller. */
final readonly class Routes implements Preset
{
    /** What may be called on Route besides the verbs, as it only reads the routes. */
    public const array reads = [
        'current', 'currentRouteAction', 'currentRouteName', 'currentRouteNamed', 'currentRouteUses',
        'getCurrentRequest', 'getCurrentRoute', 'getRoutes', 'has', 'input', 'is', 'uses',
    ];

    /** The methods that register a path, with its position, beside the verbs. */
    private const array registers = ['view' => 0, 'redirect' => 0, 'permanentRedirect' => 0, 'prefix' => 0, 'match' => 1];

    /** Laravel's test case, and what test() of Pest returns for it. */
    private const array testCases = [TestCase::class, 'Pest\Support\HigherOrderTapProxy', 'Pest\PendingCalls\TestCall'];

    /** The methods of Laravel's test case that request a path, which they take first, or after the HTTP method. */
    private const array requests = [
        'get' => 0, 'post' => 0, 'put' => 0, 'patch' => 0, 'delete' => 0, 'options' => 0, 'head' => 0, 'query' => 0,
        'getJson' => 0, 'postJson' => 0, 'putJson' => 0, 'patchJson' => 0, 'deleteJson' => 0, 'optionsJson' => 0, 'queryJson' => 0,
        'call' => 1, 'json' => 1,
    ];

    /**
     * @param  array<class-string<BackedEnum>, string|null>  $enums  the enums that hold the paths, each with its method that gives the one to request, or null when it has none
     * @param  list<BackedEnum|string>  $controllers  where controllers are, as namespaces or classes. Any class will do without it
     * @param  bool  $closures  whether a closure will do as the action
     * @param  bool  $methods  whether `[Controller::class, 'method']` will do
     * @param  list<string>  $calls  what may be called on Route besides the verbs, in any form
     * @param  list<string>  $patterns  the methods of a request that take a pattern. Without any, no pattern is checked
     *
     * @throws InvalidArgumentException when there is no enum, which would report less without an error
     */
    public function __construct(
        private array $enums,
        private array $controllers,
        private bool $closures = false,
        private bool $methods = false,
        private array $calls = self::reads,
        private array $patterns = ['is'],
    ) {
        $enums !== [] || throw new InvalidArgumentException('There are no enums that hold paths, so no path would be checked.');
    }

    public function define(): array
    {
        $cases = implode(' or ', array_map(fn (string $enum): string => substr((string) strrchr("\\$enum", '\\'), 1), array_keys($this->enums)));
        $message = "Register a route with a verb, the value of a case of $cases and "
            .($this->methods || $this->closures ? 'a controller.' : 'the ::class of an invokable controller.');
        $paths = array_fill_keys(array_keys($this->enums), null);
        $verbs = array_map(fn (string $verb): string => "!$verb", Calls::routeVerbs);
        $reads = array_map(fn (string $read): string => "!$read", $this->calls);
        $action = [new BeClassName($this->controllers, orMethod: $this->methods), ...$this->closures ? [new BeWrittenAs([Closure::class, ArrowFunction::class])] : []];
        $testCalls = array_fill_keys(self::testCases, self::requests);

        foreach (self::requests as $name => $position) {
            $testCalls["Pest\Laravel\\$name"] = $position;
        }

        return [
            new ForbiddenCall(
                [RouteFacade::class => ['*', ...$verbs, ...$reads]],
                instead: $message,
                name: 'routeRegistration',
                identifier: 'routeRegistration',
            ),
            new EveryArgument(
                [RouteFacade::class => array_fill_keys(Calls::routeVerbs, 0)],
                must: new BeCaseOf(array_keys($this->enums), whole: true),
                instead: $message,
                name: 'routeRegistrationPath',
                parameters: ['uri'],
                required: true,
                identifier: 'routeRegistration',
            ),
            new EveryArgument(
                [RouteFacade::class => array_fill_keys(Calls::routeVerbs, 1)],
                must: $action,
                instead: $message,
                name: 'routeRegistrationAction',
                parameters: ['action'],
                required: true,
                identifier: 'routeRegistration',
            ),
            new EveryArgument(
                [
                    ...array_fill_keys([Registrar::class, RouteRegistrar::class, Route::class], [...array_fill_keys(Calls::routeVerbs, 0), ...self::registers]),
                    // The verbs of the facade are checked above.
                    RouteFacade::class => self::registers,
                ],
                must: new NotBeText($paths),
                instead: "Name the path with a case of $cases.",
                name: 'routePathLiteral',
                parameters: ['uri', 'prefix'],
            ),
            new EveryArgument(
                $testCalls,
                must: new NotBeText(array_filter($this->enums) ?: $this->enums, matching: '~^/~'),
                instead: "Request the path of a case of $cases.",
                name: 'requestPathLiteral',
                mayMatchNothing: self::testCases,
                parameters: ['uri'],
            ),
            ...$this->patterns === [] ? [] : [new EveryArgument(
                array_fill_keys([Request::class, RequestFacade::class], $this->patterns),
                must: new NotBeText($this->enums),
                instead: "Match the request with a pattern of a case of $cases.",
                name: 'requestPatternLiteral',
            )],
        ];
    }
}
