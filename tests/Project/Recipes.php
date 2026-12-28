<?php

namespace Tests\Project;

use Acme\Fixture\Attributes\Source;
use Acme\Fixture\Attributes\Table;
use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\SessionKey;
use Acme\Fixture\Helpers\Money;
use Acme\Fixture\Http\Attributes\FromRequest;
use Acme\Fixture\Http\Attributes\Page;
use Acme\Fixture\Routes\Api;
use Acme\Fixture\Routes\Web;
use Acme\Fixture\Traits\DataModel;
use Acme\Fixture\Values\CredentialValue;
use Acme\Fixture\Values\EmailAddressValue;
use Acme\Fixture\Values\RefreshTokenValue;
use Acme\Fixture\Values\RevisionValue;
use Attribute;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Session\Session as SessionContract;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\Match_;
use Psr\Http\Message\StreamInterface;
use Rector\Removing\Rector\FuncCall\RemoveFuncCallRector;
use SensitiveParameterValue;
use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Zerotoprod\Ratify\ClassesIn;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectations\BeFinal;
use Zerotoprod\Ratify\Expectations\BeOfKind;
use Zerotoprod\Ratify\Expectations\BeReadonly;
use Zerotoprod\Ratify\Expectations\ExtendNothing;
use Zerotoprod\Ratify\Expectations\HaveNoPublicMethodsBesides;
use Zerotoprod\Ratify\Expectations\HaveParameterAttributes;
use Zerotoprod\Ratify\Expectations\NotUse;
use Zerotoprod\Ratify\Expectations\UseOnly;
use Zerotoprod\Ratify\Expectations\UseTraits;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\AnyOf;
use Zerotoprod\Ratify\Selectors\HavingAttribute;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\Ratify\Selectors\UsingTrait;
use Zerotoprod\RatifyPlugins\AllowedType\AllowedType;
use Zerotoprod\RatifyPlugins\CallArgument\BeCaseOf;
use Zerotoprod\RatifyPlugins\CallArgument\BeFrom;
use Zerotoprod\RatifyPlugins\CallArgument\BeWrittenAs;
use Zerotoprod\RatifyPlugins\CallArgument\CallArgument;
use Zerotoprod\RatifyPlugins\CallArgument\NotBeText;
use Zerotoprod\RatifyPlugins\Calls;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\ForbiddenOperation\ForbiddenOperation;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Zerotoprod\RatifyPlugins\InlineDecision\InlineDecision;
use Zerotoprod\RatifyPlugins\KnownKeys\KnownKeys;
use Zerotoprod\RatifyPlugins\Laravel\Calls as Laravel;
use Zerotoprod\RatifyPlugins\Laravel\ColumnString\ColumnString;
use Zerotoprod\RatifyPlugins\Laravel\LoadedRelation\LoadedRelation;
use Zerotoprod\RatifyPlugins\Laravel\Responses\Responses;
use Zerotoprod\RatifyPlugins\Laravel\Routes\Routes;
use Zerotoprod\RatifyPlugins\OneCall\OneCall;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\Pure\Pure;
use Zerotoprod\RatifyPlugins\Rector\RectorRule;

/**
 * The recipes of the README, and the plugins that have a rule of their own, as the project of the fixtures sets them up. Each is
 * what one kind of fixture is written for, and the project has all of them.
 */
final class Recipes
{
    private const string system = 'Acme\Fixture\Integrations\<System>';

    private const array queries = [Layer::models, Layer::databaseRead, Layer::databaseWrite];

    private const array calls = [Layer::callsRead, Layer::callsWrite];

    /** What changes a row, which a read does not call. */
    private const array writes = [
        '*Quietly', 'create*', 'forceCreate*', 'insert*', 'upsert', 'update*', 'delete*', 'forceDelete*', 'save*', 'push',
        'touch*', 'truncate', 'restore*', 'increment*', 'decrement*', 'fill', 'forceFill',
    ];

    /** What branches, opens a transaction or runs a second query. */
    private const array branches = [
        'transaction', 'beginTransaction', 'commit', 'rollBack', 'getConnection',
        'when', 'unless', 'each', 'eachById', 'chunk', 'chunkById', 'tap', 'pipe',
        'with', 'load', 'loadMissing', 'fresh', 'refresh',
        'findOr', 'firstOr', 'firstOrNew', 'firstOrCreate', 'createOrFirst',
        'updateOrCreate', 'updateOrInsert', 'incrementOrCreate',
        // A method that is only named when the code runs.
        '{dynamic}',
    ];

    /** @return list<string> */
    public static function names(): array
    {
        return [
            'outside', 'sensitiveData', 'rawInput', 'modelConstruction', 'pageProps', 'responses', 'routes', 'apiCall', 'database',
            'cacheAccess', 'cacheQueries', 'cacheKeys', 'sessionAccess', 'sessionQueries', 'sessionKeys', 'sessionValues',
            'config', 'debugging', 'dataModels', 'arithmetic', 'codes', 'inlineDecision', 'types', 'columnString', 'purity', 'knownKeys',
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function of(string ...$names): array
    {
        /** @var list<Contribution|Preset> */
        return array_merge(...array_map(fn (string $name): array => self::{$name}(), $names));
    }

    /** @return list<Contribution|Preset> */
    public static function all(): array
    {
        return self::of(...self::names());
    }

    public static function data(): Selector
    {
        return new UsingTrait(DataModel::class);
    }

    public static function pure(): Selector
    {
        return new AnyOf(self::data(), new In(Layer::values, Layer::rules, Layer::mappers));
    }

    /** What a query or a call may take beside a scalar. */
    private static function inputs(Selector ...$also): Selector
    {
        return new AnyOf(self::data(), new In(Layer::values), new OfKind(Kind::Enum), ...$also);
    }

    /** @return list<Contribution|Preset> */
    public static function outside(): array
    {
        return [
            new ForbiddenCall('query', calls: Laravel::database, message: 'Ask a query.', in: [Layer::app], except: self::queries),
            new ForbiddenCall('transaction', calls: [ConnectionInterface::class => ['transaction'], DB::class => ['transaction']], message: 'Use a transaction class.', in: [Layer::app], except: [Layer::transactions, ...self::queries]),
            new ForbiddenCall('http', calls: [...Laravel::http, self::system.'\<System>Client' => ['*', '__construct']], message: 'Send a call.', in: [Layer::app], except: [Layer::integrations]),
            new ForbiddenCall('outside', calls: [
                ...Calls::files, ...Calls::processes,
                ...Laravel::filesystem, ...Laravel::queue, ...Laravel::redis, ...Laravel::mail, ...Laravel::events,
                self::system.'\Read' => ['*', '__construct'],
                self::system.'\Write' => ['*', '__construct'],
            ], message: 'Do it in an action.', in: [Layer::app], except: [Layer::actions, ...self::queries]),
            new LoadedRelation(in: [Layer::app], except: self::queries),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sensitiveData(): array
    {
        $sent = [Layer::props, Layer::responses];
        $opened = [Layer::values, Layer::integrations, Layer::casts];

        return [
            new ForbiddenCall('reveal', calls: [
                'Acme\Fixture\Values' => ['reveal'],
                SensitiveParameterValue::class => ['getValue'],
                // Also opened elsewhere, which the next entry says.
                EmailAddressValue::class => ['!*'],
            ], message: 'Pass the value on.', except: $opened),
            new ForbiddenCall('revealEmail', calls: [EmailAddressValue::class => ['reveal']], message: 'Pass the value on.', except: [...$opened, Layer::database, Layer::controllers]),
            new ForbiddenType('sensitiveString', types: ['string'], message: 'Take a value.', names: '/(?<!page)(?<!rewrite)(?<!page_)(?<!rewrite_)(?:token|secret|password|jwt|credential|email)$/i', in: [Layer::app], except: [Layer::values, ...$sent]),
            new EveryClass(new In(...$sent), must: [new NotUse([CredentialValue::class, RefreshTokenValue::class])], because: 'A secret is never given to the browser.', name: 'secretsNotSent', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function rawInput(): array
    {
        return [
            new ForbiddenCall('rawInput', calls: [
                Request::class => ['*', '!header', ...Laravel::requestMetadata],
                RequestFacade::class => ['*', '!header', ...Laravel::requestMetadata],
                ParameterBag::class => ['*'],
                HeaderBag::class => ['*'],
                ResponseHeaderBag::class => ['!*'],
            ], message: 'Take the request model.', except: [FromRequest::class]),
            // All of them are what a header model is built from.
            new ForbiddenCall('namedHeader', calls: [Request::class => ['header'], RequestFacade::class => ['header']], message: 'Build a header model from $Request->header().', minArguments: 1, except: [FromRequest::class]),
            new ForbiddenCall('requestModel', calls: ['Acme\Fixture\Http\Requests' => ['from', 'of', '__construct']], message: 'Take it as a parameter.', except: [FromRequest::class, Layer::requests]),
            new ForbiddenCall('validator', calls: ['validator', Validator::class => ['*'], Factory::class => ['*']], message: 'Validate in the request model.', minArguments: 1, except: [FromRequest::class]),
            new ForbiddenCode('formRequests', message: 'Take the request model.', classes: [FormRequest::class], in: [Layer::app]),
            new EveryClass(new AllOf(new In(Layer::controllers), new OfKind(Kind::Class_)), must: [new HaveParameterAttributes(['Acme\Fixture\Http\Requests' => FromRequest::class])], because: 'A request model is injected.', name: 'requests', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function modelConstruction(): array
    {
        return [
            new ForbiddenCall('response', calls: ['Acme\Fixture\Http\Responses' => ['__construct']], message: 'Use from().', except: [Layer::responses]),
            new CallArgument('responseArray', calls: ['Acme\Fixture\Http\Responses' => ['from' => 0]], must: new BeWrittenAs([Array_::class]), message: 'Write the array here.', except: [Layer::responses]),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function pageProps(): array
    {
        return [
            new CallArgument('pageProps', calls: ['inertia' => 1, 'Inertia\Inertia' => ['render' => 1], 'Inertia\ResponseFactory' => ['render' => 1]], must: new BeFrom([Layer::props], attribute: Page::class, through: ['toArray']), message: 'Pass a props model.', parameters: ['props']),
        ];
    }

    /** @return list<Preset> */
    public static function responses(): array
    {
        return [new Responses(in: [Layer::controllers, 'routes/'], models: [Layer::responses, Layer::props])];
    }

    /** @return list<Preset> */
    public static function routes(): array
    {
        return [new Routes(enums: [Web::class => 'uri', Api::class => 'uri'], controllers: [Layer::controllers])];
    }

    /** @return list<Contribution|Preset> */
    public static function apiCall(): array
    {
        $system = self::system;
        // Not another call, which the client of another system would be.
        $shape = [
            new HaveNoPublicMethodsBesides('__construct', '__invoke'),
            new UseOnly(["$system\\<System>Client", "$system\\DataModels", 'Acme\Fixture\Values', StreamInterface::class]),
        ];

        return [
            new ClassesIn("$system\\Read", must: $shape, mayBeMissing: true),
            new ClassesIn("$system\\Write", must: $shape, mayBeMissing: true),
            new OneCall('apiCall', calls: ["$system\\<System>Client" => ['*', '!messageUrl']], in: self::calls, message: 'Send one request.'),
            new AllowedType('apiCallTakes', builtIn: ['scalar'], classes: self::inputs(), message: 'Take values and DataModels.', targets: ['parameter'], in: self::calls),
            new AllowedType('apiCallReturns', builtIn: ['scalar'], classes: new AnyOf(self::data(), new Named(StreamInterface::class)), message: 'Return a DataModel.', targets: ['return'], lists: true, in: self::calls),
            new ForbiddenCall('httpOutsideClient', calls: Laravel::http, message: 'Send it with the client.', in: self::calls),
            new ForbiddenCall('newClient', calls: ["$system\\<System>Client" => ['__construct']], message: 'Take the client in the constructor.', in: self::calls),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function database(): array
    {
        $in = [Layer::databaseRead, Layer::databaseWrite];
        $builders = fn (array $methods): array => array_fill_keys([Model::class, Builder::class, QueryBuilder::class, Relation::class, DB::class, ConnectionInterface::class], $methods);

        return [
            new OneCall('databaseQuery', calls: Laravel::database, in: $in, message: 'Make one query.'),
            new ForbiddenCall('databaseReadWrites', calls: $builders(self::writes), message: 'A read changes nothing.', in: [Layer::databaseRead]),
            new ForbiddenCall('databaseBranches', calls: $builders(self::branches), message: 'Join, or write another query.', in: $in),
            new ForbiddenCode('databaseLogic', message: 'Decide elsewhere.', nodes: ForbiddenCode::logic, in: $in),
            new AllowedType('databaseTakes', builtIn: ['scalar', 'scalar[]'], classes: self::inputs(new Implementing(DateTimeInterface::class), new Named(DateTimeInterface::class)), message: 'Take values and DataModels.', targets: ['parameter'], lists: true, in: $in),
            new AllowedType('databaseReads', builtIn: ['bool'], classes: new AnyOf(self::data(), new Named(Authenticatable::class)), message: 'Return a DataModel.', targets: ['return'], lists: true, in: [Layer::databaseRead]),
            new AllowedType('databaseWrites', builtIn: ['bool'], classes: null, message: 'Return a bool, and fail by throwing.', targets: ['return'], in: [Layer::databaseWrite]),
            new EveryClass(new In(...$in), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'databaseQueries', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function cacheAccess(): array
    {
        return [new ForbiddenCall('cache', calls: Laravel::cache, message: 'Ask a query.', in: [Layer::app], except: [Layer::cacheRead, Layer::cacheWrite])];
    }

    /** @return list<Contribution|Preset> */
    public static function cacheQueries(): array
    {
        $in = [Layer::cacheRead, Layer::cacheWrite];
        $reads = ['*', '!get', '!has', '!missing', '!many', '!string', '!integer', '!float', '!boolean', '!array'];

        return [
            new OneCall('cacheQuery', calls: Laravel::cache, in: $in, message: 'Make one call to the cache.'),
            new ForbiddenCall('cacheReadWrites', calls: [Cache::class => $reads, Repository::class => $reads], message: 'A read changes nothing.', in: [Layer::cacheRead]),
            new ForbiddenCall('cacheStores', calls: [Cache::class => ['store', 'driver', 'tags', 'lock'], CacheFactory::class => ['store']], message: 'Use the default store.', in: $in),
            new ForbiddenCode('cacheLogic', message: 'Decide elsewhere.', nodes: ForbiddenCode::logic, in: $in),
            new AllowedType('cacheTakes', builtIn: ['scalar', 'scalar[]'], classes: self::inputs(), message: 'Take values and DataModels.', targets: ['parameter'], lists: true, in: $in),
            new AllowedType('cacheReads', builtIn: ['bool'], classes: self::data(), message: 'Return a DataModel.', targets: ['return'], lists: true, in: [Layer::cacheRead]),
            new AllowedType('cacheWrites', builtIn: ['bool'], classes: null, message: 'Return a bool, and fail by throwing.', targets: ['return'], in: [Layer::cacheWrite]),
            new EveryClass(new In(...$in), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'cacheQueries', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function cacheKeys(): array
    {
        $in = [Layer::cacheRead, Layer::cacheWrite];
        $keyed = ['*' => 0];

        return [
            new CallArgument('cacheKey', calls: [Cache::class => $keyed, Repository::class => $keyed], must: new BeCaseOf([CacheKey::class]), message: 'Use a case of CacheKey.', parameters: ['key', 'keys', 'values'], required: true, in: $in),
            // `cache()` gives the store, and takes no key.
            new CallArgument('cacheFunctionKey', calls: ['cache' => 0], must: new BeCaseOf([CacheKey::class]), message: 'Use a case of CacheKey.', in: $in),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sessionAccess(): array
    {
        $except = [Layer::sessionRead, Layer::sessionWrite];

        return [
            new ForbiddenCall('session', calls: Laravel::session, message: 'Ask a query.', in: [Layer::app], except: $except),
            new ForbiddenCall('sessionWrites', calls: [...Laravel::sessionWrites, ...Laravel::inertiaSessionWrites], message: 'Write it in a query.', in: [Layer::app], except: $except),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sessionQueries(): array
    {
        $in = [Layer::sessionRead, Layer::sessionWrite];
        $reads = ['*', '!get', '!has', '!hasAny', '!exists', '!missing', '!all', '!only', '!except', '!token'];

        return [
            // Merged, as both have entries for a request.
            // @phpstan-ignore argument.type
            new OneCall('sessionQuery', calls: array_merge_recursive(Laravel::session, Laravel::sessionWrites), in: $in, message: 'Make one call to the session.'),
            new ForbiddenCall('sessionReadWrites', calls: array_fill_keys([Session::class, SessionContract::class, SessionManager::class], $reads), message: 'A read changes nothing.', in: [Layer::sessionRead]),
            new ForbiddenCall('sessionStores', calls: [Session::class => ['driver'], SessionManager::class => ['driver']], message: 'Use the default store.', in: $in),
            new ForbiddenCode('sessionLogic', message: 'Decide elsewhere.', nodes: ForbiddenCode::logic, in: $in),
            new AllowedType('sessionTakes', builtIn: ['scalar', 'scalar[]'], classes: self::inputs(), message: 'Take values and DataModels.', targets: ['parameter'], lists: true, in: $in),
            new AllowedType('sessionReads', builtIn: ['bool'], classes: self::data(), message: 'Return a DataModel.', targets: ['return'], lists: true, in: [Layer::sessionRead]),
            new AllowedType('sessionWritten', builtIn: ['void'], classes: null, message: 'Return nothing, and fail by throwing.', targets: ['return'], in: [Layer::sessionWrite]),
            new EveryClass(new In(...$in), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'sessionQueries', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sessionKeys(): array
    {
        $keyed = array_fill_keys(['get', 'put', 'pull', 'push', 'has', 'hasAny', 'exists', 'missing', 'only', 'except', 'forget', 'flash', 'now', 'remember', 'increment', 'decrement', 'all'], 0);
        $message = 'Use a case of SessionKey.';

        return [
            new CallArgument('sessionKey', calls: array_fill_keys([Session::class, SessionContract::class, SessionManager::class], $keyed), must: new BeCaseOf([SessionKey::class]), message: $message, parameters: ['key', 'keys'], required: true),
            // `session()` gives the store, and takes no key.
            new CallArgument('sessionFunctionKey', calls: ['session' => 0], must: new BeCaseOf([SessionKey::class]), message: $message),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sessionValues(): array
    {
        return [
            new CallArgument('sessionValue', calls: [
                ...array_fill_keys([Session::class, SessionContract::class, SessionManager::class], ['put' => [1, 'values'], 'push' => 1, 'flash' => 1, 'now' => 1, 'replace' => 'values']),
                'session' => 'values',
            ], must: new BeFrom([Layer::sessionDataModels]), message: 'Build a DataModel, and store its toArray() in the session.', parameters: ['value']),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function config(): array
    {
        return [
            new ForbiddenCode('config', message: 'Inject it.', classes: [Config::class, 'Config', 'Illuminate\Config', 'Illuminate\Contracts\Config', 'Illuminate\Container\Attributes\Config']),
            new ForbiddenCall('configCall', calls: ['config', 'env'], message: 'Inject it.'),
            new CallArgument('configService', calls: [
                'app' => 0, 'resolve' => 0,
                Container::class => ['make' => 0, 'makeWith' => 0, 'get' => 0],
                App::class => ['make' => 0, 'makeWith' => 0, 'get' => 0],
            ], must: new NotBeText(matching: '/^config$/'), message: 'Inject it.', parameters: ['abstract', 'name', 'id']),
            new ForbiddenText('configInViews', in: ['resources/views'], pattern: Laravel::configInText, message: 'Inject it.'),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function debugging(): array
    {
        return [
            new ForbiddenCall('debugging', calls: ['dd', 'ddd', 'dump', 'ray', 'var_dump'], message: 'Remove it.'),
            new ForbiddenCode('exit', message: 'Throw instead.', nodes: [Exit_::class]),
            new RectorRule(RemoveFuncCallRector::class, ['dd', 'dump', 'ray', 'var_dump']),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function dataModels(): array
    {
        $models = [Layer::headers, Layer::requests, Layer::responses];
        $because = 'A DataModel is a final readonly class that extends nothing and uses the trait.';

        return [
            new EveryClass(new In(...$models), must: [new BeOfKind(Kind::Class_)], because: $because, name: 'dataModels.kind', mayMatchNothing: true),
            new EveryClass(new AllOf(new In(...$models), new OfKind(Kind::Class_)), must: [new BeFinal, new BeReadonly, new ExtendNothing, new UseTraits([DataModel::class])], because: $because, name: 'dataModels', mayMatchNothing: true),
        ];
    }

    /** @return list<Preset> */
    public static function arithmetic(): array
    {
        return [new ForbiddenOperation('revisionArithmetic', names: '/^revision$/i', operators: ['+', '-'], operand: 'literal', message: 'Use RevisionValue.', except: [RevisionValue::class])];
    }

    /** @return list<Preset> */
    public static function codes(): array
    {
        return [
            new ForbiddenCode('dbFacade', message: 'Use Eloquent.', classes: ['Illuminate\Support\Facades\DB', 'DB']),
            new ForbiddenCode('match', message: 'Name the decision.', nodes: [Match_::class]),
            new ForbiddenCode('arrayShape', message: 'Read the value into a DataModel.', comments: '/@var\s+\??(?:array|object)\{/'),
            new ForbiddenCode('todo', message: 'Remove the to-do marker.', comments: '/\bTODO\b|@todo\b/'),
            new ForbiddenCode('attributeDescription', message: 'Write the description as #[Documentation(\'...\')] on the attribute, not in a docblock.', comments: '/\/\*\*[\s*]*[^@\s*\/]/', of: new HavingAttribute(Attribute::class)),
        ];
    }

    /** @return list<Preset> */
    public static function inlineDecision(): array
    {
        return [new InlineDecision(in: [Layer::actions, Layer::controllers], branching: Laravel::branching, computing: [...InlineDecision::computing, ...Laravel::computing])];
    }

    /** @return list<Preset> */
    public static function types(): array
    {
        return [
            new ForbiddenType('modelParameter', types: [Model::class], message: 'Take its DataModel, or the key.', targets: ['parameter'], in: [Layer::app], except: [Layer::casts]),
            new ForbiddenType('modelReturnType', types: [Model::class], message: 'Return its DataModel.', targets: ['return'], in: [Layer::app], except: [Layer::models, Layer::database]),
            new ForbiddenType('stringBucket', names: '/^bucket(name)?$/i', types: ['string'], message: 'Take a value.', in: [Layer::actions, Layer::integrations]),
            new ForbiddenType('stringGeneration', names: '/^generation$/i', types: ['string'], message: 'Take a value.', in: [Layer::actions], targets: ['parameter']),
        ];
    }

    /** @return list<Preset> */
    public static function columnString(): array
    {
        // The enums of Sources/Mail are found as well, and left out as they have no table.
        return [new ColumnString(paths: ['app/Sources/*/*.php'], attribute: Table::class)];
    }

    /** @return list<Preset> */
    public static function purity(): array
    {
        return [new Pure(of: self::pure(), pure: [...Pure::pure, ...Laravel::pure, Money::class], except: [DataModel::class])];
    }

    /** @return list<Preset> */
    public static function knownKeys(): array
    {
        return [new KnownKeys('sourceKey', of: self::data(), attribute: Source::class, attributeProperty: 'source', orPropertyName: false)];
    }
}
