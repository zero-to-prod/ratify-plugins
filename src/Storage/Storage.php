<?php

namespace Zerotoprod\RatifyPlugins\Storage;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store as CacheStore;
use Illuminate\Contracts\Session\Session as SessionContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Scalar\InterpolatedString;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanService;
use Zerotoprod\RatifyPlugins\TypedArgument\TypedArgument;

/**
 * Only queries reach the database, the session, the cache and any other store, and each of them does one thing.
 *
 * A store is off until it has a `keyEnum`, or there is a `<store>Read` or `<store>Write` layer.
 *
 * @phpstan-type Entry array{keyEnum?: class-string|null, keysChecked?: string, valuesFrom?: list<BackedEnum|string>, valueCalls?: array<string, int|'values'>, begins?: array<class-string, list<string>>, readReturns?: list<string>, writeReturns?: list<string>, forbiddenMethods?: list<string>, facades?: list<string>, classes?: list<string>, functions?: list<string>, accessors?: array<string, list<string>>, writers?: array<string, list<string>>, readMethods?: list<string>, keyedMethods?: list<string>, keylessMethods?: list<string>}
 */
final readonly class Storage implements Preset
{
    /** What signs in or out, which writes to the session. */
    private const array signing = ['attempt', 'attemptWhen', 'login', 'loginUsingId', 'logout', 'logoutCurrentDevice', 'logoutOtherDevices'];

    /** What Laravel's own stores are reached through. The name of a method may hold a `*`, and `!name` takes one out. */
    private const array stores = [
        'session' => [
            'writeReturns' => ['void'],
            'facades' => [Session::class],
            'classes' => [SessionContract::class, SessionManager::class],
            'functions' => ['session'],
            'accessors' => [Request::class => ['session', 'getSession'], RequestFacade::class => ['session', 'getSession']],
            // Flashed messages, errors and input, the intended URL, Inertia's flash data and history, and signing in or out.
            'writers' => [
                Request::class => ['flash', 'flashOnly', 'flashExcept', 'flush'],
                RequestFacade::class => ['flash', 'flashOnly', 'flashExcept', 'flush'],
                RedirectResponse::class => [
                    'exceptInput', 'onlyInput', 'preserveFragment', 'with*',
                    '!withCookie', '!withCookies', '!withException', '!withFragment', '!withHeaders',
                    '!withoutCookie', '!withoutFragment', '!withoutHeader',
                ],
                Redirector::class => ['guest', 'intended', 'setIntendedUrl'],
                Redirect::class => ['guest', 'intended', 'setIntendedUrl'],
                'Inertia\ResponseFactory' => ['flash', 'clearHistory', 'preserveFragment', 'forgetFlashed', 'pullFlashed'],
                'Inertia\Inertia' => ['flash', 'clearHistory', 'preserveFragment', 'forgetFlashed', 'pullFlashed'],
                'Inertia\Response' => ['flash'],
                Guard::class => self::signing,
                AuthFactory::class => self::signing,
                Auth::class => self::signing,
            ],
            'readMethods' => ['get', 'has', 'hasAny', 'exists', 'missing', 'all', 'only', 'except', 'token'],
            'keyedMethods' => [
                'get', 'put', 'pull', 'push', 'has', 'hasAny', 'exists', 'missing', 'only', 'except', 'forget', 'flash', 'now', 'remember', 'increment', 'decrement',
            ],
            'keylessMethods' => ['invalidate', 'flush', 'regenerate*', 'token'],
            'valueCalls' => ['put' => 1, 'push' => 1, 'flash' => 1, 'now' => 1, 'replace' => 'values'],
        ],
        'cache' => [
            'writeReturns' => ['bool'],
            'facades' => [Cache::class],
            'classes' => [CacheFactory::class, Repository::class, CacheStore::class, CacheManager::class],
            'functions' => ['cache'],
            'readMethods' => ['get', 'has', 'missing', 'many', 'string', 'integer', 'float', 'boolean', 'array'],
            'keyedMethods' => ['*'],
            'valueCalls' => ['put' => 1, 'add' => 1, 'set' => 1, 'forever' => 1, 'putMany' => 'values', 'setMultiple' => 'values'],
        ],
        // Nothing here says how it is reached, as AdapterOutsideAction reports that.
        'database' => [
            'begins' => [Model::class => ['query', '__construct']],
            'readReturns' => [Authenticatable::class],
            'writeReturns' => ['bool'],
            'readMethods' => [
                '*', '!*Quietly', '!create*', '!forceCreate*', '!insert*', '!upsert', '!update*', '!delete*', '!forceDelete*', '!save*', '!push',
                '!touch*', '!truncate', '!restore*', '!increment*', '!decrement*', '!fill', '!forceFill',
            ],
            // What branches, opens a transaction or runs a second query.
            'forbiddenMethods' => [
                'transaction', 'beginTransaction', 'commit', 'rollBack', 'getConnection',
                'when', 'unless', 'each', 'eachById', 'chunk', 'chunkById', 'tap', 'pipe',
                'with', 'load', 'loadMissing', 'fresh', 'refresh',
                'findOr', 'firstOr', 'firstOrNew', 'firstOrCreate', 'createOrFirst',
                'updateOrCreate', 'updateOrInsert', 'incrementOrCreate',
            ],
        ],
    ];

    /** Those of a package that need not be installed. Any other class of a store has to exist. */
    private const array optional = ['Inertia\ResponseFactory', 'Inertia\Inertia', 'Inertia\Response'];

    /** The settings of a store, with the values of those that take only some. */
    private const array settings = [
        'keyEnum' => null, 'keysChecked' => ['everywhere', 'queries'], 'valuesFrom' => null, 'valueCalls' => null, 'begins' => null, 'readReturns' => null, 'writeReturns' => null, 'forbiddenMethods' => null,
        'facades' => null, 'classes' => null, 'functions' => null, 'accessors' => null, 'writers' => null,
        'readMethods' => null, 'keyedMethods' => null, 'keylessMethods' => null,
    ];

    /** What a query may take besides scalars, values, enums and DataModels. */
    private const array inputClasses = [DateTimeInterface::class];

    /** What decides, calculates or defers. */
    private const array forbiddenSyntax = [
        Expr\Ternary::class, Expr\Match_::class, Expr\Throw_::class, Expr\NullsafeMethodCall::class, Expr\NullsafePropertyFetch::class,
        BinaryOp\Coalesce::class, BinaryOp\BooleanAnd::class, BinaryOp\BooleanOr::class,
        BinaryOp\LogicalAnd::class, BinaryOp\LogicalOr::class, BinaryOp\LogicalXor::class,
        BinaryOp\Plus::class, BinaryOp\Minus::class, BinaryOp\Mul::class, BinaryOp\Div::class, BinaryOp\Mod::class,
        BinaryOp\Concat::class, BinaryOp\Pow::class, BinaryOp\Spaceship::class,
        Expr\Instanceof_::class, InterpolatedString::class, Expr\Closure::class, Expr\ArrowFunction::class,
        Expr\Assign::class, Expr\AssignOp::class, Expr\FuncCall::class,
    ];

    /** @var array<string, Entry> */
    private array $stores;

    /**
     * The role `dataModel`, which the plugin DataModels brings, is optional. Without it, what a query takes and a read returns is not checked.
     *
     * @param  array<string, Entry>  $stores  the settings of each store, by its name. For the database, the session and the cache, a list is added to what is known of them. `writeReturns` and anything else replaces it
     * @param  string  $method  the one that runs a query
     * @param  list<class-string>  $alsoInputClasses  more that a query may take
     * @param  list<class-string<Node>>  $alsoForbiddenSyntax  more nodes that a query does without
     *
     * @throws InvalidArgumentException when a store has a setting or a value that there is not, which would change what is reported without an error
     */
    public function __construct(
        array $stores = [],
        private string $method = '__invoke',
        private array $alsoInputClasses = [],
        private array $alsoForbiddenSyntax = [],
    ) {
        $this->stores = self::merged(self::stores, $stores);
    }

    public function define(): array
    {
        return [
            new PhpStanService(StoreCalls::class, ['stores' => array_map(fn (array $entry): array => array_diff_key($entry, ['valuesFrom' => 1, 'valueCalls' => 1]), $this->stores), 'optional' => self::optional]),
            ...array_merge([], ...array_map($this->rulesOf(...), array_keys($this->stores), array_values($this->stores))),
        ];
    }

    /**
     * Each store has rules of its own, which an exemption may name, and none for what it does not say.
     *
     * @param  Entry  $entry
     * @return list<Preset|Contribution>
     */
    private function rulesOf(string $name, array $entry): array
    {
        $layers = ["{$name}Read", "{$name}Write"];
        $rules = [];

        if (($entry['begins'] ?? $entry['facades'] ?? []) !== []) {
            $rules[] = new PhpStanRule(QueryRule::class, [
                'store' => $name,
                'method' => $this->method,
                'forbiddenSyntax' => [...self::forbiddenSyntax, ...$this->alsoForbiddenSyntax],
                'inputClasses' => [...self::inputClasses, ...$this->alsoInputClasses],
            ], entry: $name, in: $layers, identifier: "{$name}Query", needs: ['values']);
        }

        if (array_intersect_key($entry, ['facades' => 1, 'classes' => 1, 'functions' => 1, 'accessors' => 1, 'writers' => 1]) !== []) {
            $rules[] = new PhpStanRule(StoreAccessRule::class, ['store' => $name], entry: $name, in: ['app'], except: $layers, identifier: "{$name}OutsideStorage");
        }

        if (isset($entry['keyEnum'])) {
            $rules[] = new PhpStanRule(StoreKeyRule::class, ['store' => $name], entry: $name, in: ($entry['keysChecked'] ?? '') === 'queries' ? $layers : null, identifier: "{$name}Key");
        }

        if (($entry['valuesFrom'] ?? []) !== []) {
            $rules[] = self::values($name, $entry);
        }

        return $rules;
    }

    /**
     * What is stored is from a DataModel, however the store is reached.
     *
     * @param  Entry  $entry
     */
    private static function values(string $store, array $entry): TypedArgument
    {
        return new TypedArgument(
            "{$store}Value",
            message: "Build a DataModel, and store its toArray() in the $store.",
            from: $entry['valuesFrom'] ?? [],
            calls: [
                ...array_fill_keys($entry['functions'] ?? [], 'values'),
                ...array_fill_keys([...$entry['facades'] ?? [], ...$entry['classes'] ?? []], $entry['valueCalls'] ?? []),
            ],
            parameters: ['value'],
        );
    }

    /**
     * What is known of the stores, with what is given.
     *
     * @param  array<string, array<string, mixed>>  $merged  what is known
     * @param  array<string, Entry>  $stores
     * @return array<string, Entry>
     */
    private static function merged(array $merged, array $stores): array
    {
        foreach ($stores as $name => $entry) {
            $merged[$name] ??= [];

            foreach ($entry as $setting => $value) {
                array_key_exists($setting, self::settings) || throw new InvalidArgumentException("The store $name has an unknown $setting.");
                $values = self::settings[$setting];
                $values === null || in_array($value, $values, true)
                    || throw new InvalidArgumentException("The $setting of the store $name is none of ".implode(', ', $values).'.');

                $known = $merged[$name][$setting] ?? null;
                // Lists of methods are kept by class, so those of one that is known are added to.
                $merged[$name][$setting] = is_array($known) && is_array($value) && $setting !== 'writeReturns' ? array_merge_recursive($known, $value) : $value;
            }
        }

        /** @var array<string, Entry> */
        return $merged;
    }
}
