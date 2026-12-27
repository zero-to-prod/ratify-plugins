<?php

namespace Zerotoprod\RatifyPlugins\Routes;

use BackedEnum;
use Illuminate\Contracts\Routing\Registrar;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\Route as RouteFacade;
use InvalidArgumentException;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\LiteralArgument\LiteralArgument;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Every path is a case of an enum, wherever it is registered, requested or matched, and a route is registered with one and a controller. */
final readonly class Routes implements Plugin
{
    /** What takes a request: a controller with one method, by its class alone, or a method of one or a closure as well. */
    private const array actions = ['invokable', 'any'];

    /** What may be called on Route besides the verbs, as it only reads the routes. */
    private const array allowedCalls = [
        'current', 'currentRouteAction', 'currentRouteName', 'currentRouteNamed', 'currentRouteUses',
        'getCurrentRequest', 'getCurrentRoute', 'getRoutes', 'has', 'input', 'is', 'uses',
    ];

    /** The methods that register a path, with its position. */
    private const array registers = [
        'get' => 0, 'post' => 0, 'put' => 0, 'patch' => 0, 'delete' => 0, 'options' => 0, 'query' => 0, 'any' => 0,
        'view' => 0, 'redirect' => 0, 'permanentRedirect' => 0, 'prefix' => 0, 'match' => 1,
    ];

    /** Laravel's test case, and what test() of Pest returns for it. */
    private const array testCases = [TestCase::class, 'Pest\Support\HigherOrderTapProxy', 'Pest\PendingCalls\TestCall'];

    /** The methods of Laravel's test case that request a path, which they take first, or after the HTTP method. */
    private const array requests = [
        'get' => 0, 'post' => 0, 'put' => 0, 'patch' => 0, 'delete' => 0, 'options' => 0, 'head' => 0, 'query' => 0,
        'getJson' => 0, 'postJson' => 0, 'putJson' => 0, 'patchJson' => 0, 'deleteJson' => 0, 'optionsJson' => 0, 'queryJson' => 0,
        'call' => 1, 'json' => 1,
    ];

    /** The methods of a request that take a pattern. */
    private const array patternMethods = ['is'];

    /**
     * @param  array<class-string<BackedEnum>, string|null>  $enums  the enums that hold the paths, each with its method that gives the one to request, or null when it has none
     * @param  string  $action  one of the actions
     * @param  list<string>  $alsoAllowedCalls  more that may be called on Route
     * @param  list<string>  $alsoPatternMethods  more methods of a request that take a pattern
     * @param  string|null  $registrationTip  how to register a route
     *
     * @throws InvalidArgumentException when there is no enum, or the action is not one of those, which would report less without an error
     */
    public function __construct(
        private array $enums,
        private string $action = 'invokable',
        private array $alsoAllowedCalls = [],
        private array $alsoPatternMethods = [],
        private ?string $registrationTip = null,
    ) {
        $enums !== [] || throw new InvalidArgumentException('There are no enums that hold paths, so no path would be checked.');
        in_array($action, self::actions, true) || throw new InvalidArgumentException("The action is $action, which is none of ".implode(', ', self::actions).'.');
    }

    public function plugins(): array
    {
        return [
            new PhpStanRule(RouteRegistrationRule::class, [
                'enums' => $this->enums, 'action' => $this->action, 'allowedCalls' => [...self::allowedCalls, ...$this->alsoAllowedCalls],
            ], tip: $this->registrationTip, needs: ['controllers']),
            new LiteralArgument(
                'routePathLiteral',
                message: 'Name the path with',
                enums: array_fill_keys(array_keys($this->enums), null),
                calls: array_fill_keys([Registrar::class, RouteRegistrar::class, Route::class, RouteFacade::class], self::registers),
                parameters: ['uri', 'prefix'],
            ),
            new LiteralArgument(
                'requestPathLiteral',
                message: 'Request the path of',
                enums: array_filter($this->enums) ?: $this->enums,
                calls: [...array_fill_keys(self::testCases, self::requests), ...array_combine(array_map(fn (string $name): string => "Pest\Laravel\\$name", array_keys(self::requests)), self::requests)],
                parameters: ['uri'],
                text: '~^/~',
            ),
            new LiteralArgument(
                'requestPatternLiteral',
                message: 'Match the request with a pattern of',
                enums: $this->enums,
                calls: array_fill_keys([Request::class, RequestFacade::class], array_fill_keys([...self::patternMethods, ...$this->alsoPatternMethods], null)),
            ),
        ];
    }
}
