<?php

namespace Zerotoprod\RatifyPlugins\Laravel;

use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Cache\Store as CacheStore;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Filesystem\Filesystem as FilesystemContract;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Contracts\Session\Session as SessionContract;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\PendingMail;
use Illuminate\Routing\Redirector;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HigherOrderCollectionProxy;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** What Laravel reaches outside through, and what of it is pure, for the arguments of a rule. */
final readonly class Calls
{
    public const array http = [
        Http::class => ['*'],
        PendingRequest::class => ['*', '__construct'],
        HttpFactory::class => ['*', '__construct'],
    ];

    /** Without transactions, which are often opened in another place. */
    public const array database = [
        DB::class => ['*', '!transaction'],
        ConnectionInterface::class => ['*', '!transaction'],
        Model::class => ['*', '!transaction'],
        EloquentBuilder::class => ['*'],
        QueryBuilder::class => ['*'],
        Relation::class => ['*'],
        HigherOrderCollectionProxy::class => ['*'],
    ];

    public const array filesystem = [
        Storage::class => ['*'],
        File::class => ['*'],
        FilesystemContract::class => ['*', '__construct'],
        Filesystem::class => ['*', '__construct'],
    ];

    public const array queue = [
        'dispatch', 'dispatch_sync',
        Queue::class => ['*'],
        QueueContract::class => ['*'],
        Bus::class => ['*'],
        BusDispatcher::class => ['*'],
        'Illuminate\Foundation\Bus\Dispatchable' => ['dispatch', 'dispatchIf', 'dispatchUnless', 'dispatchSync', 'dispatchAfterResponse'],
    ];

    public const array redis = [Redis::class => ['*', '!enableEvents']];

    public const array mail = [
        Mail::class => ['*'],
        Mailer::class => ['*'],
        PendingMail::class => ['*', '__construct'],
        Notification::class => ['*'],
    ];

    public const array events = [
        'event', 'broadcast',
        Event::class => ['*'],
        EventDispatcher::class => ['*'],
        'Illuminate\Foundation\Events\Dispatchable' => ['dispatch', 'dispatchIf', 'dispatchUnless', 'broadcast'],
    ];

    public const array cache = [
        'cache',
        Cache::class => ['*'],
        CacheFactory::class => ['*'],
        CacheRepository::class => ['*'],
        CacheStore::class => ['*'],
        CacheManager::class => ['*'],
    ];

    public const array session = [
        'session',
        Session::class => ['*'],
        SessionContract::class => ['*'],
        SessionManager::class => ['*'],
        Request::class => ['session', 'getSession'],
        RequestFacade::class => ['session', 'getSession'],
    ];

    private const array signing = ['attempt', 'attemptWhen', 'login', 'loginUsingId', 'logout', 'logoutCurrentDevice', 'logoutOtherDevices'];

    /** What writes to the session without naming it: flashed messages, errors and input, the intended URL, and signing in or out. */
    public const array sessionWrites = [
        Request::class => ['flash', 'flashOnly', 'flashExcept', 'flush'],
        RequestFacade::class => ['flash', 'flashOnly', 'flashExcept', 'flush'],
        RedirectResponse::class => [
            'exceptInput', 'onlyInput', 'preserveFragment', 'with*',
            '!withCookie', '!withCookies', '!withException', '!withFragment', '!withHeaders',
            '!withoutCookie', '!withoutFragment', '!withoutHeader',
        ],
        Redirector::class => ['guest', 'intended', 'setIntendedUrl'],
        Redirect::class => ['guest', 'intended', 'setIntendedUrl'],
        Guard::class => self::signing,
        AuthFactory::class => self::signing,
        Auth::class => self::signing,
    ];

    /** The same of Inertia's flash data and history, for a project that has it. */
    public const array inertiaSessionWrites = [
        'Inertia\ResponseFactory' => ['flash', 'clearHistory', 'preserveFragment', 'forgetFlashed', 'pullFlashed'],
        'Inertia\Inertia' => ['flash', 'clearHistory', 'preserveFragment', 'forgetFlashed', 'pullFlashed'],
        'Inertia\Response' => ['flash'],
    ];

    /** The methods of a route facade that register one with a path and an action. */
    public const array routeVerbs = ['get', 'post', 'put', 'patch', 'delete', 'options', 'query', 'any'];

    /** What a request says of itself beside what it was given, to spread into the methods of a class. */
    public const array requestMetadata = [
        '!path', '!decodedPath', '!method', '!isMethod', '!getMethod', '!url', '!fullUrl', '!fullUrlWithQuery', '!fullUrlWithoutQuery',
        '!root', '!getHost', '!host', '!httpHost', '!schemeAndHttpHost', '!getScheme', '!secure', '!isSecure', '!segment', '!segments',
        '!is', '!routeIs', '!fullUrlIs', '!route', '!user', '!ip', '!ips', '!ajax', '!pjax', '!prefetch', '!expectsJson', '!wantsJson',
        '!isJson', '!accepts', '!acceptsJson', '!acceptsHtml', '!prefers', '!fingerprint', '!hasValidSignature', '!session', '!getSession',
    ];

    /** A regular expression for text that reads configuration, such as that of a Blade view, which PHPStan does not read. */
    public const string configInText = '/\bconfig\s*+\(|\bConfig::|\bFacades\\\\Config\b|\bIlluminate\\\\(?:\w++\\\\)*?Config\\\\'
        .'|(?:\[|\b(?:app|make|resolve)\()\s*+([\'"])config\1/';

    /** Functions that branch on their first argument, for ForbiddenDecision. */
    public const array branching = ['abort_if', 'abort_unless', 'throw_if', 'throw_unless'];

    /** Classes whose methods work out an answer, for ForbiddenDecision. */
    public const array computing = [Str::class, Stringable::class];

    /** Classes and functions of Laravel's that are pure, for Pure. */
    public const array pure = [
        Arr::class, Collection::class, MessageBag::class, ViewErrorBag::class, Str::class, Stringable::class, ValidationRule::class,
        HeaderUtils::class, 'collect', 'class_basename', 'data_get', 'value', 'filled', 'blank',
    ];
}
