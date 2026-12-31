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
use Zerotoprod\RatifyPlugins\Calls;
use Zerotoprod\RatifyPlugins\EveryArgument\BeCaseOf;
use Zerotoprod\RatifyPlugins\EveryArgument\BeFrom;
use Zerotoprod\RatifyPlugins\EveryArgument\BeWrittenAs;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\EveryArgument\NotBeText;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenClass\ForbiddenClass;
use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenComment;
use Zerotoprod\RatifyPlugins\ForbiddenDecision\ForbiddenDecision;
use Zerotoprod\RatifyPlugins\ForbiddenOperation\ForbiddenOperation;
use Zerotoprod\RatifyPlugins\ForbiddenString\ForbiddenString;
use Zerotoprod\RatifyPlugins\ForbiddenSyntax\ForbiddenSyntax;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Zerotoprod\RatifyPlugins\KnownKeys\KnownKeys;
use Zerotoprod\RatifyPlugins\Laravel\Calls as Laravel;
use Zerotoprod\RatifyPlugins\Laravel\ForbiddenColumnString\ForbiddenColumnString;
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
            'config', 'debugging', 'dataModels', 'arithmetic', 'codes', 'inlineDecision', 'types', 'columnString', 'forbiddenString', 'purity', 'knownKeys',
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
            new ForbiddenCall(Laravel::database, instead: 'Ask a query.', name: 'query', in: [Layer::app], except: self::queries),
            new ForbiddenCall([ConnectionInterface::class => ['transaction'], DB::class => ['transaction']], instead: 'Use a transaction class.', name: 'transaction', in: [Layer::app], except: [Layer::transactions, ...self::queries]),
            new ForbiddenCall([...Laravel::http, self::system.'\<System>Client' => ['*', '__construct']], instead: 'Send a call.', name: 'http', in: [Layer::app], except: [Layer::integrations]),
            new ForbiddenCall([
                ...Calls::files, ...Calls::processes,
                ...Laravel::filesystem, ...Laravel::queue, ...Laravel::redis, ...Laravel::mail, ...Laravel::events,
                self::system.'\Read' => ['*', '__construct'],
                self::system.'\Write' => ['*', '__construct'],
            ], instead: 'Do it in an action.', name: 'outside', in: [Layer::app], except: [Layer::actions, ...self::queries]),
            new LoadedRelation(in: [Layer::app], except: self::queries),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sensitiveData(): array
    {
        $sent = [Layer::props, Layer::responses];
        $opened = [Layer::values, Layer::integrations, Layer::casts];

        return [
            new ForbiddenCall([
                'Acme\Fixture\Values' => ['reveal'],
                SensitiveParameterValue::class => ['getValue'],
                // Also opened elsewhere, which the next entry says.
                EmailAddressValue::class => ['!*'],
            ], instead: 'Pass the value on.', name: 'reveal', except: $opened),
            new ForbiddenCall([EmailAddressValue::class => ['reveal']], instead: 'Pass the value on.', name: 'revealEmail', except: [...$opened, Layer::database, Layer::controllers]),
            new ForbiddenType(['string'], instead: 'Take a value.', name: 'sensitiveString', in: [Layer::app], except: [Layer::values, ...$sent], namesMatching: '/(?<!page)(?<!rewrite)(?<!page_)(?<!rewrite_)(?:token|secret|password|jwt|credential|email)$/i'),
            new EveryClass(new In(...$sent), must: [new NotUse([CredentialValue::class, RefreshTokenValue::class])], because: 'A secret is never given to the browser.', name: 'secretsNotSent', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function rawInput(): array
    {
        return [
            new ForbiddenCall([
                Request::class => ['*', '!header', ...Laravel::requestMetadata],
                RequestFacade::class => ['*', '!header', ...Laravel::requestMetadata],
                ParameterBag::class => ['*'],
                HeaderBag::class => ['*'],
                ResponseHeaderBag::class => ['!*'],
            ], instead: 'Take the request model.', name: 'rawInput', except: [FromRequest::class]),
            // All of them are what a header model is built from.
            new ForbiddenCall([Request::class => ['header'], RequestFacade::class => ['header']], instead: 'Build a header model from $Request->header().', name: 'namedHeader', except: [FromRequest::class], minArguments: 1),
            new ForbiddenCall(['Acme\Fixture\Http\Requests' => ['from', 'of', '__construct']], instead: 'Take it as a parameter.', name: 'requestModel', except: [FromRequest::class, Layer::requests]),
            new ForbiddenCall(['validator', Validator::class => ['*'], Factory::class => ['*']], instead: 'Validate in the request model.', name: 'validator', except: [FromRequest::class], minArguments: 1),
            new ForbiddenClass([FormRequest::class], instead: 'Take the request model.', name: 'formRequests', in: [Layer::app]),
            new EveryClass(new AllOf(new In(Layer::controllers), new OfKind(Kind::Class_)), must: [new HaveParameterAttributes(['Acme\Fixture\Http\Requests' => FromRequest::class])], because: 'A request model is injected.', name: 'requests', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function modelConstruction(): array
    {
        return [
            new ForbiddenCall(['Acme\Fixture\Http\Responses' => ['__construct']], instead: 'Use from().', name: 'response', except: [Layer::responses]),
            new EveryArgument(['Acme\Fixture\Http\Responses' => ['from' => 0]], must: new BeWrittenAs([Array_::class]), instead: 'Write the array here.', name: 'responseArray', except: [Layer::responses]),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function pageProps(): array
    {
        return [
            new EveryArgument(['inertia' => 1, 'Inertia\Inertia' => ['render' => 1], 'Inertia\ResponseFactory' => ['render' => 1]], must: new BeFrom([Layer::props], attribute: Page::class, through: ['toArray']), instead: 'Pass a props model.', name: 'pageProps', parameters: ['props']),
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
            new OneCall(["$system\\<System>Client" => ['*', '!messageUrl']], instead: 'Send one request.', name: 'apiCall', in: self::calls),
            new AllowedType(['scalar', self::inputs()], instead: 'Take values and DataModels.', name: 'apiCallTakes', in: self::calls, targets: ['parameter']),
            new AllowedType(['scalar', new AnyOf(self::data(), new Named(StreamInterface::class))], instead: 'Return a DataModel.', name: 'apiCallReturns', in: self::calls, targets: ['return'], lists: true),
            new ForbiddenCall(Laravel::http, instead: 'Send it with the client.', name: 'httpOutsideClient', in: self::calls),
            new ForbiddenCall(["$system\\<System>Client" => ['__construct']], instead: 'Take the client in the constructor.', name: 'newClient', in: self::calls),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function database(): array
    {
        $in = [Layer::databaseRead, Layer::databaseWrite];
        $builders = fn (array $methods): array => array_fill_keys([Model::class, Builder::class, QueryBuilder::class, Relation::class, DB::class, ConnectionInterface::class], $methods);

        return [
            new OneCall(Laravel::database, instead: 'Make one query.', name: 'databaseQuery', in: $in),
            new ForbiddenCall($builders(self::writes), instead: 'A read changes nothing.', name: 'databaseReadWrites', in: [Layer::databaseRead]),
            new ForbiddenCall($builders(self::branches), instead: 'Join, or write another query.', name: 'databaseBranches', in: $in),
            new ForbiddenSyntax(ForbiddenSyntax::logic, instead: 'Decide elsewhere.', name: 'databaseLogic', in: $in),
            new AllowedType(['scalar', 'scalar[]', self::inputs(new Implementing(DateTimeInterface::class), new Named(DateTimeInterface::class))], instead: 'Take values and DataModels.', name: 'databaseTakes', in: $in, targets: ['parameter'], lists: true),
            new AllowedType(['bool', new AnyOf(self::data(), new Named(Authenticatable::class))], instead: 'Return a DataModel.', name: 'databaseReads', in: [Layer::databaseRead], targets: ['return'], lists: true),
            new AllowedType(['bool'], instead: 'Return a bool, and fail by throwing.', name: 'databaseWrites', in: [Layer::databaseWrite], targets: ['return']),
            new EveryClass(new In(...$in), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'databaseQueries', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function cacheAccess(): array
    {
        return [new ForbiddenCall(Laravel::cache, instead: 'Ask a query.', name: 'cache', in: [Layer::app], except: [Layer::cacheRead, Layer::cacheWrite])];
    }

    /** @return list<Contribution|Preset> */
    public static function cacheQueries(): array
    {
        $in = [Layer::cacheRead, Layer::cacheWrite];
        $reads = ['*', '!get', '!has', '!missing', '!many', '!string', '!integer', '!float', '!boolean', '!array'];

        return [
            new OneCall(Laravel::cache, instead: 'Make one call to the cache.', name: 'cacheQuery', in: $in),
            new ForbiddenCall([Cache::class => $reads, Repository::class => $reads], instead: 'A read changes nothing.', name: 'cacheReadWrites', in: [Layer::cacheRead]),
            new ForbiddenCall([Cache::class => ['store', 'driver', 'tags', 'lock'], CacheFactory::class => ['store']], instead: 'Use the default store.', name: 'cacheStores', in: $in),
            new ForbiddenSyntax(ForbiddenSyntax::logic, instead: 'Decide elsewhere.', name: 'cacheLogic', in: $in),
            new AllowedType(['scalar', 'scalar[]', self::inputs()], instead: 'Take values and DataModels.', name: 'cacheTakes', in: $in, targets: ['parameter'], lists: true),
            new AllowedType(['bool', self::data()], instead: 'Return a DataModel.', name: 'cacheReads', in: [Layer::cacheRead], targets: ['return'], lists: true),
            new AllowedType(['bool'], instead: 'Return a bool, and fail by throwing.', name: 'cacheWrites', in: [Layer::cacheWrite], targets: ['return']),
            new EveryClass(new In(...$in), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'cacheQueries', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function cacheKeys(): array
    {
        $in = [Layer::cacheRead, Layer::cacheWrite];
        $keyed = ['*' => 0];

        return [
            new EveryArgument([Cache::class => $keyed, Repository::class => $keyed], must: new BeCaseOf([CacheKey::class]), instead: 'Use a case of CacheKey.', name: 'cacheKey', in: $in, parameters: ['key', 'keys', 'values'], required: true),
            // `cache()` gives the store, and takes no key.
            new EveryArgument(['cache' => 0], must: new BeCaseOf([CacheKey::class]), instead: 'Use a case of CacheKey.', name: 'cacheFunctionKey', in: $in),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sessionAccess(): array
    {
        $except = [Layer::sessionRead, Layer::sessionWrite];

        return [
            new ForbiddenCall(Laravel::session, instead: 'Ask a query.', name: 'session', in: [Layer::app], except: $except),
            new ForbiddenCall([...Laravel::sessionWrites, ...Laravel::inertiaSessionWrites], instead: 'Write it in a query.', name: 'sessionWrites', in: [Layer::app], except: $except),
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
            new OneCall(array_merge_recursive(Laravel::session, Laravel::sessionWrites), instead: 'Make one call to the session.', name: 'sessionQuery', in: $in),
            new ForbiddenCall(array_fill_keys([Session::class, SessionContract::class, SessionManager::class], $reads), instead: 'A read changes nothing.', name: 'sessionReadWrites', in: [Layer::sessionRead]),
            new ForbiddenCall([Session::class => ['driver'], SessionManager::class => ['driver']], instead: 'Use the default store.', name: 'sessionStores', in: $in),
            new ForbiddenSyntax(ForbiddenSyntax::logic, instead: 'Decide elsewhere.', name: 'sessionLogic', in: $in),
            new AllowedType(['scalar', 'scalar[]', self::inputs()], instead: 'Take values and DataModels.', name: 'sessionTakes', in: $in, targets: ['parameter'], lists: true),
            new AllowedType(['bool', self::data()], instead: 'Return a DataModel.', name: 'sessionReads', in: [Layer::sessionRead], targets: ['return'], lists: true),
            new AllowedType(['void'], instead: 'Return nothing, and fail by throwing.', name: 'sessionWritten', in: [Layer::sessionWrite], targets: ['return']),
            new EveryClass(new In(...$in), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'sessionQueries', mayMatchNothing: true),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sessionKeys(): array
    {
        $keyed = array_fill_keys(['get', 'put', 'pull', 'push', 'has', 'hasAny', 'exists', 'missing', 'only', 'except', 'forget', 'flash', 'now', 'remember', 'increment', 'decrement', 'all'], 0);
        $message = 'Use a case of SessionKey.';

        return [
            new EveryArgument(array_fill_keys([Session::class, SessionContract::class, SessionManager::class], $keyed), must: new BeCaseOf([SessionKey::class]), instead: $message, name: 'sessionKey', parameters: ['key', 'keys'], required: true),
            // `session()` gives the store, and takes no key.
            new EveryArgument(['session' => 0], must: new BeCaseOf([SessionKey::class]), instead: $message, name: 'sessionFunctionKey'),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function sessionValues(): array
    {
        return [
            new EveryArgument([
                ...array_fill_keys([Session::class, SessionContract::class, SessionManager::class], ['put' => [1, 'values'], 'push' => 1, 'flash' => 1, 'now' => 1, 'replace' => 'values']),
                'session' => 'values',
            ], must: new BeFrom([Layer::sessionDataModels]), instead: 'Build a DataModel, and store its toArray() in the session.', name: 'sessionValue', parameters: ['value']),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function config(): array
    {
        return [
            new ForbiddenClass([Config::class, 'Config', 'Illuminate\Config', 'Illuminate\Contracts\Config', 'Illuminate\Container\Attributes\Config'], instead: 'Inject it.', name: 'config'),
            new ForbiddenCall(['config', 'env'], instead: 'Inject it.', name: 'configCall'),
            new EveryArgument([
                'app' => 0, 'resolve' => 0,
                Container::class => ['make' => 0, 'makeWith' => 0, 'get' => 0],
                App::class => ['make' => 0, 'makeWith' => 0, 'get' => 0],
            ], must: new NotBeText(matching: '/^config$/'), instead: 'Inject it.', name: 'configService', parameters: ['abstract', 'name', 'id']),
            new ForbiddenText(Laravel::configInText, 'Inject it.', 'configInViews', ['resources/views']),
        ];
    }

    /** @return list<Contribution|Preset> */
    public static function debugging(): array
    {
        return [
            new ForbiddenCall(['dd', 'ddd', 'dump', 'ray', 'var_dump'], instead: 'Remove it.', name: 'debugging'),
            new ForbiddenSyntax([Exit_::class], instead: 'Throw instead.', name: 'exit'),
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
        return [new ForbiddenOperation(['+', '-'], namesMatching: '/^revision$/i', instead: 'Use RevisionValue.', name: 'revisionArithmetic', except: [RevisionValue::class], operand: 'literal')];
    }

    /** @return list<Preset> */
    public static function codes(): array
    {
        return [
            new ForbiddenClass(['Illuminate\Support\Facades\DB', 'DB'], instead: 'Use Eloquent.', name: 'dbFacade'),
            new ForbiddenSyntax([Match_::class], instead: 'Name the decision.', name: 'match'),
            new ForbiddenComment('/@var\s+\??(?:array|object)\{/', instead: 'Read the value into a DataModel.', name: 'arrayShape'),
            new ForbiddenComment('/\bTODO\b|@todo\b/', instead: 'Remove the to-do marker.', name: 'todo'),
            new ForbiddenComment('/\/\*\*[\s*]*[^@\s*\/]/', instead: 'Write the description as #[Documentation(\'...\')] on the attribute, not in a docblock.', name: 'attributeDescription', declaring: new HavingAttribute(Attribute::class)),
        ];
    }

    /** @return list<Preset> */
    public static function inlineDecision(): array
    {
        return [new ForbiddenDecision(in: [Layer::actions, Layer::controllers], branching: Laravel::branching, computing: [...ForbiddenDecision::computing, ...Laravel::computing])];
    }

    /** @return list<Preset> */
    public static function types(): array
    {
        return [
            new ForbiddenType([Model::class], instead: 'Take its DataModel, or the key.', name: 'modelParameter', in: [Layer::app], except: [Layer::casts], targets: ['parameter']),
            new ForbiddenType([Model::class], instead: 'Return its DataModel.', name: 'modelReturnType', in: [Layer::app], except: [Layer::models, Layer::database], targets: ['return']),
            new ForbiddenType(['string'], instead: 'Take a value.', name: 'stringBucket', in: [Layer::actions, Layer::integrations], namesMatching: '/^bucket(name)?$/i'),
            new ForbiddenType(['string'], instead: 'Take a value.', name: 'stringGeneration', in: [Layer::actions], targets: ['parameter'], namesMatching: '/^generation$/i'),
        ];
    }

    /** @return list<Preset> */
    public static function columnString(): array
    {
        // The enums of Sources/Mail are found as well, and left out as they have no table.
        return [new ForbiddenColumnString(paths: ['app/Sources/*/*.php'], attribute: Table::class)];
    }

    /** @return list<Preset> */
    public static function forbiddenString(): array
    {
        return [new ForbiddenString(['pending_order', '/checkout'], instead: 'Use a case of SessionKey or Web.', name: 'forbiddenString')];
    }

    /** @return list<Preset> */
    public static function purity(): array
    {
        return [new Pure(self::pure(), except: [DataModel::class], mayUse: [...Pure::pure, ...Laravel::pure, Money::class])];
    }

    /** @return list<Preset> */
    public static function knownKeys(): array
    {
        return [new KnownKeys(self::data(), name: 'sourceKey', attribute: Source::class, attributeProperty: 'source', orPropertyName: false)];
    }
}
