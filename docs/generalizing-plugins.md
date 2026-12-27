# Generalizing the plugins

Recommendations only. Nothing in `src/` has been changed. Backwards compatibility is ignored throughout.

## Summary

The package goes from **24 plugins to 15**, and from **19 PHPStan checks to 12**, not counting the four tools.

- **Most of the overfitting is duplication.** Ten plugins need no class at all. They are general checks with one project's folders, names or messages built in.
- **The shared core is the root cause.** Rules look up folders by fixed names (`values`, `calls`, `mappers`) and classes by five fixed roles. `absentLayers` exists only to say "I do not have the folder you assumed".
- **Lists of facts are the real value of several plugins**, such as which session methods write. They are private and can mostly only be added to. They should be public constants.
- **Some rules miss code today.** Ten defects were reproduced, twice. See [Defects to fix regardless](#defects-to-fix-regardless).

### What "overfit" means here

A plugin is overfit when its *rule* fixes one project's folders, class shape, naming or wording, so that a project with the same concern and another shape cannot use it. A default that can be replaced is fine. A default that can only be added to is not.

### Verdicts

| Plugin | Overfit | Verdict |
| --- | --- | --- |
| `ForbiddenCall` | No | Keep, with a better matcher |
| `ForbiddenCode` | Partly | Narrow to `classes`, `nodes`, `comments` |
| `ForbiddenType` | No | Keep, drop `allowed` |
| `InlineDecision` | Slightly | Keep, make its lists replaceable |
| `ReplaceFuncCall` | No | Keep, typed entries |
| `ColumnString` | Partly | Keep as a Laravel plugin, drop `tableName` |
| `LiteralArgument`, `TypedArgument` | Slightly | Merge into **`CallArgument`** |
| `ArithmeticOnName` | Yes | Generalize to **`ForbiddenOperation`** |
| `SourceKey` | Yes | Generalize to **`KnownKeys`** |
| `ImpureNoun` | Yes | Generalize to **`Pure`** |
| `ApiCall` | Yes | Generalize to **`OneCall`**; the rest is a recipe |
| `Storage` | Yes | Recipe, one for each store |
| `Routes`, `Responses` | Yes | Delete their rules; keep presets without rules |
| `AdapterOutsideAction` | Yes | Recipe, plus a small **`LoadedRelation`** |
| `ModelConstruction` | Yes | Recipe |
| `Reveal`, `SensitiveData` | Yes | Recipe |
| `RequestsAreInjected`, `HeadersAreModels` | Yes | One recipe |
| `ConfigIsInjected`, `NoDebuggingCalls`, `DataModels` | Yes | Recipe |

## The resulting set

**General (11).** Their rules name no framework. `Pure` and `InlineDecision` do so today in their default lists (`Str`, `Collection`, `abort_if`), which move to `Laravel\Calls`.

| Plugin | Says |
| --- | --- |
| `ForbiddenCall` | These calls are not made, or not here |
| `CallArgument` | What these calls are given is of this kind |
| `OneCall` | Each class here makes one of these calls, once |
| `Pure` | These classes use only what is known to be pure |
| `ForbiddenCode` | These names, nodes or comments are not written here |
| `ForbiddenType` | A declaration does not use these types |
| `AllowedType` | A declaration uses only these types |
| `ForbiddenOperation` | These operators are not applied to something of this name |
| `InlineDecision` | A condition here is an answer, not a calculation |
| `KnownKeys` | An array written for a builder has no key that it ignores |
| `ReplaceFuncCall` | Rector rewrites this function to that method |

**Laravel (4).** In a `Laravel\` namespace, openly about Laravel.

| Plugin | Has a rule of its own |
| --- | --- |
| `ColumnString`, `LoadedRelation` | Yes |
| `Routes`, `Responses` | No, they only compose the general ones |

### Why these do not merge further

A deny-list is silent on what it does not know. An allow-list reports it. They are different promises, so each pair stays apart by default:

- **`ForbiddenCall` and `Pure`.** Written as a deny-list, `Pure` would let every new dependency pass.
- **`ForbiddenCall` and `CallArgument`.** A missing argument, or `foo(...)`, passes a constraint and breaks a prohibition.
- **`ForbiddenType` and `AllowedType`.** This is the weakest of the three. Both read declarations, and one plugin with `types: ['*', '!bool']` might do. They stay apart because `AllowedType` also needs a selector, lists and a filter of methods. Merging them was not tried.

`ColumnString` and `CallArgument` also stay apart. One knows the *vocabulary* and the other the *position*. Run on `ColumnString`'s fixture, `LiteralArgument` found 6 of the 18 marked lines and wrongly reported another.

### When a bundle deserves a class

1. If it holds a check that nothing else can express, that check is a **plugin**.
2. If several of its entries must agree on the same long table of facts *that the package knows*, it is a **preset**. `Routes` needs one list of verbs in three entries, and `Responses` the position of the body and headers in each call that builds a response.
3. Otherwise it is a **recipe**: a documented block to paste into `ratify.php`.

`Storage` fails the second test. A working preset needed nine arguments, and nearly every fact in it came from the project: what reaches the store, which calls write, what no query may call. That is a recipe with a class around it.

The facts themselves are always public constants, so a recipe does not go stale when Laravel changes.

## The core

Two questions share one string vocabulary today. Separate them:

- **Where is this code?** A place: a namespace, class or path. `Places` answers this well and stays.
- **What is this class?** By folder, parent, trait, attribute or name. Ratify's `Selector` already says all of these. `Boundaries` reimplements it with five fixed names.

**Delete:** `ClassRole`, `LayerRole`, `Boundaries`, and the `layers`, `absentLayers`, `needs` and `mustExist` arguments. `Boundaries::isA()` and `isAny()` move to a small reflection service. `Signature` is replaced by `AllowedType`.

A project's vocabulary becomes ordinary variables in `ratify.php`:

```php
$data = new UsingTrait(DataModel::class); // or HavingAttribute, In
// With a base class. Extending does not match the base itself, and a parameter may be typed as it:
// $data = new AnyOf(new Extending(Record::class), new Named(Record::class));
$pure = new AnyOf($data, new In(Layer::values, Layer::rules));
```

A selector reaches a check as a matcher:

```php
final class ClassMatcher
{
    public function __construct(ReflectionProvider $ReflectionProvider, Selector $Selector);

    public function matches(string $class): bool;

    public function matchesType(Type $Type): bool;

    /** Whether the code is in such a class. Code without a named class counts as one of its namespace. */
    public function holds(Scope $Scope): bool;
}

final readonly class PhpStanRule implements Contribution
{
    /**
     * @param  array<string, mixed>  $options  a Selector in it reaches the check as a ClassMatcher
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places and class keys that may match nothing
     */
    public function __construct(
        public string $class,
        public array $options = [],
        public ?string $entry = null,
        public ?array $in = null,
        public array $except = [],
        public ?string $identifier = null,
        public ?string $tip = null,
        public array $mayMatchNothing = [],
    ) {}
}
```

An enum case becomes its **value**, never its name. A `Layer` enum stays useful to a project, but no plugin knows its cases.

**The code of the trait or base class itself** is not in the selector, and has to be named in `except` where a rule should pass it: `new Pure(of: $pure, except: [DataModel::class])`.

**A project's own selector** has to be registered as a service as well, nested ones too. PHPStan does not see a class that is hidden in a serialized argument, and gave old results from its cache after the selector's `match()` had changed. Ratify's own selectors, and changed arguments, were invalidated correctly. `Argument` objects travel in the same way and probably need the same.

**Safety must not get weaker.** A rule that would silently report nothing has to be refused. What can be known, and when, differs:

- A place in `in`, or as a key of `calls`, that is in the project's namespaces must match a file, a class or an empty folder, compared as `Places` compares. A plain folder check is not enough: on macOS it accepts `Shop\data`, which `Places` never matches. This is checked when the configuration is written, by file name first, which took 28 ms for 3,000 classes. Reading each file took 10 s.
- Any other key of `calls`, and any vendor class that a selector names, must be a class that PHPStan's reflection finds. This is checked when the rule is made. Composer's maps cannot answer it: they refused the alias `DB` and the extension class `Redis`.
- A selector that matches no class of the project is reported once, in a test, as ratify does for `EveryClass`.
- An `except` that matches nothing is not refused, as it makes a rule louder. Neither is a function that does not exist, such as `ddd` or `ray`.

Every plugin that takes `in` or `calls` also takes `mayMatchNothing` and passes it on. The signatures below leave it out.

**Do not** turn `Places` into a `Selector`. `In` has no paths and no `**`, and does not match the namespace itself.

**What is lost.** `DataModels` now tells four other plugins what a DataModel is. Afterwards `$data` is passed to each, so make it a required argument. Leaving it out would otherwise narrow the check silently.

## The general plugins

### The shape of `calls`

One format everywhere, replacing the two that `Call::isOneOf()` and `Call::given()` take:

```php
[
    'validator',                                   // a function
    'inertia' => 1,                                // a function, and the position of its argument
    Log::class => ['*' => 1, '!debug'],            // methods of a class, interface or trait
    'App\Http\Requests' => ['from', '__construct'], // methods of any class in a place
]
```

- `!name` wins, under whichever key it is.
- When a call in a chain is reported, the calls made on its result are not.
- A key that is no class, trait or place is refused, as [above](#the-core).
- A dynamic name, `$Model->{$name}()`, is matched by a name of its own. Today `''` happens to match it.
- `put([key => value])` reading the array's values becomes an explicit option of the call. Today it applies to every call.

The place key is what makes `ModelConstruction` unnecessary.

### `ForbiddenCall`

The signature stays. The message begins with what was called.

```php
new ForbiddenCall(string $name, array $calls, string $message, int $minArguments = 0, ?array $in = null, array $except = [], ?string $identifier = null)
```

### `CallArgument`

Replaces `LiteralArgument`, `TypedArgument`, `RouteRegistrationRule`, `StoreKeyRule`, most of `ResponseBodyRule`, and the argument modes of `ModelConstruction`.

```php
final readonly class CallArgument implements Preset
{
    /**
     * @param  Argument|non-empty-list<Argument>  $must  any one will do
     * @param  list<string>  $parameters  the names of the argument, for a call that gives it by name
     * @param  bool  $required  whether a call without the argument, or `foo(...)`, is reported
     */
    public function __construct(
        private string $name,
        private array $calls,
        private Argument|array $must,
        private string $message,
        private array $parameters = [],
        private bool $required = false,
        private ?array $in = null,
        private array $except = [],
        private ?string $identifier = null,
    ) {}
}

interface Argument
{
    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool;

    /** @return list<array{Node, Node}> each node to replace and what replaces it, when there is one answer */
    public function replacements(Expr $Expr): array;
}
```

| Argument | Accepts |
| --- | --- |
| `NotBeText(enums, matching)` | Anything but a written text. A variable passes |
| `BeCaseOf(enums)` | A case of an enum. A variable does not pass |
| `BeFrom(places, attribute, through)` | An object from a place, or what is read from one |
| `BeResultOf(calls)` | What one of these calls returns |
| `BeWrittenAs(nodes)` | An expression of this form, such as an array or closure |
| `BeClassName(from, orMethod)` | `Foo::class`, or `[Foo::class, 'method']` |
| `BeOfType(types)` | A value of a built-in type, such as `scalar`. Without it `response($html)` is reported wrongly |

`NotBeText` takes `array $enums = [], ?string $matching = null`: either is enough. `BeCaseOf` looks inside a written array of keys itself.

Seven is the ceiling. Anything more particular is a project's own `Argument`. The conditions are objects rather than more options, so `CallArgument` itself does not grow.

The rule has to listen for `Expr`, not `CallLike`, or `required` misses `json(...)`. `replacements()` returns pairs because one new expression loses the formatting: `->value.$Request` became `->value . $Request`.

### `OneCall`

`ApiCallRule` and `QueryRule` have the same core and were split by how the client is reached. One sees only `$this->client->send()`, the other only `Cache::get()`. Each is blind to the other form: a session query with an *injected* session is refused, and an API call that also takes a logger "sends 2". `OneCall` decides by type and accepts both.

```php
new OneCall(
    string $name,
    array $calls,
    array $in,
    string $message,
    array $except = [],
)
```

It reports a class that makes none or several, and a call in a loop, closure or constructor.

`calls` may list every way to reach the thing. What is called on the result of a matching call, through any methods or properties, belongs to the same operation, so `Order::query()->whereKey($id)->delete()` is one. Counting each link instead reported four valid queries. The other side of it is that `Cache::store()->forget()` is one as well, so a store that should not be switched is forbidden by name.

Do not add options for types, reads or syntax: each is another plugin here, and adding them rebuilds `Storage`. An option for "the method is that one statement" was tried and dropped. `ForbiddenCode` with `Assign` in its nodes reports the same methods.

### `Pure`

```php
/**
 * @param  Selector  $of  the classes held pure, which may use each other
 * @param  array  $pure  what else they may use. Any other class is reported
 * @param  array  $impure  what is reported after all, as `calls`
 */
new Pure(Selector $of, array $pure = self::pure, array $impure = self::impure, array $except = [], ?string $tip = null)
```

Five `also…` arguments become two replaceable lists. It no longer needs the `calls` role, and no longer relies on `AdapterOutsideAction` to report a query made in a value.

PHPStan's own purity cannot replace the list of functions: it also calls `sort`, `json_decode` and `mb_strtolower` impure.

### `ForbiddenOperation`

`ArithmeticOnName` with any binary operator, and a message in place of `use`:

```php
new ForbiddenOperation('revision', names: '/^revision$/i', operators: ['+', '-'], operand: 'literal', message: 'Use RevisionValue.', except: [RevisionValue::class]),

new ForbiddenOperation('timing', names: '/token$/i', operators: ['==', '===', '!=', '!=='], message: 'Use hash_equals().'),
```

### `KnownKeys`

```php
new KnownKeys(
    string $name,
    Selector $of,
    array $builders = ['from' => 0], // the position of the array. `__construct` is `new`
    ?string $attribute = null,
    ?string $attributeProperty = null, // required with an attribute. `source` was one project's name
    bool $orPropertyName = true,
    bool $allowDynamic = false,
    ?string $tip = null,
)
```

It knows properties and one attribute. A class that reads its keys in custom code would get false reports, so leave such classes out of `of`.

### `ForbiddenType` and `AllowedType`

`ForbiddenType` loses `allowed`, and gains the target `constant`. `allowed` frees one *name* in a class where `except` frees the whole class, so an entry that used it becomes a narrower `names`.

`AllowedType` is its allow-list. It takes over what `Signature` does for `ApiCall` and `Storage`:

```php
new AllowedType(
    string $name,
    array $builtIn,       // 'scalar', 'bool', 'void', ...; 'scalar[]' for a list of them
    ?Selector $classes,
    string $message,
    array $targets = ['parameter', 'return'],
    bool $lists = false,  // whether a list of $classes will do
    array $methods = ['*', '!__construct'],
    ?array $in = null,
    array $except = [],
)
```

Docblock types cost nothing extra: PHPStan's reflection of a method has merged them already. Parameters and returns usually differ, and then take an entry each. The constructor is left out by default, as it takes the client or logger. `scalar[]` is apart from `lists`, as `list<string>` would otherwise pass wherever a list of DataModels does.

### The others

- **`ForbiddenCode`** loses `functions`, which is `ForbiddenCall`, and `services`, which guesses the container by variable name. `app('config')` becomes a `CallArgument` with `NotBeText(matching: '/^config$/')`.
- **`InlineDecision`** has `message` in place of `tip`, and `asking`, `branching` and `computing` can be replaced. It is an opinion about style more than a boundary, so `in` is required. Nothing else here can see a condition. Making it more general would take a dozen options for one user.
- **`ReplaceFuncCall`** takes `Replacement` objects, so that PHPStan checks them, not a run-time validator.
- **`ForbiddenText`**, of the Pest tool, takes a list of folders and a `files` pattern, for Twig or JavaScript. **`ForbiddenFunctions`** goes. A project with Pest and without PHPStan loses that check.

## The Laravel plugins

`Laravel\Calls` holds the facts as constants in the shape of `calls`: `http`, `database`, `queue`, `redis`, `mail`, `events`, `cache`, `session`, `sessionWrites`, `routeVerbs`. The 30 or so calls that write to the session are the most valuable of them. `requestMetadata` is the exception to the shape: a list of `!method` names, to spread into the methods of a class. Functions of PHP itself (`files`, `processes`, `clock`, `random`) go in a general `Calls`, replacing `Functions::io`, which mixes files, processes, network and mail.

```php
new Routes(array $enums, array $controllers, bool $closures = false, bool $methods = false, array $calls = self::reads, array $patterns = ['is'])

new Responses(array $in, array $models, bool $headers = true)

new LoadedRelation(?array $in = null, array $except = [], ?string $tip = null)

new ColumnString(array $paths, ?string $attribute = null, array $ignoredColumns = [], ?string $tip = null)
```

- **`Routes`** replaces its rule exactly, on this project and on the second test project. `patterns` is today's `alsoPatternMethods`. The entry for literals leaves out the verbs of the facade, or a bad path is reported twice. It also accepts `self::class` and named arguments, which are refused today.
- **`Responses`** loses `props`, `attribute` and `unwrap`. Today it refuses an empty `props`, so a JSON API without Inertia cannot use it at all. The props of a page are one `CallArgument`, [below](#recipes). The position of the headers in each call (`response`, `json`, `make`, `noContent`, `view`, `redirect`, `new JsonResponse`) is a table in the preset, where the rule uses the return type.
- **`LoadedRelation`** reports `$Order->items`, which can query the database and is no call. It cannot tell a relation that was loaded before, and says so in its message. It is the one thing that `ForbiddenCall` cannot take over from `AdapterOutsideAction`.
- **`ColumnString`** loses `tableName`. It only affects the automatic fix: all three values report the same 18 lines.

`tests/BoundaryTest.php` requires each folder to hold a plugin of its name, and must allow the `Laravel\` namespace.

## Recipes

These go in the README, in place of the plugins. `$data`, `$queries`, `$calls` and `$cache` are variables of the project's `ratify.php`.

**What leads outside is used in one place** (was `AdapterOutsideAction`)

```php
new ForbiddenCall('query', calls: Laravel\Calls::database, message: 'Ask a query.', except: $queries),
new ForbiddenCall('transaction', calls: [ConnectionInterface::class => ['transaction']], message: 'Use a transaction class.', except: [Layer::transactions, ...$queries]),
new ForbiddenCall('http', calls: [...Laravel\Calls::http, 'App\Integrations\<System>\<System>Client' => ['*', '__construct']], message: 'Send a call.', except: [Layer::integrations]),
new ForbiddenCall('outside', calls: [
    ...Calls::files, ...Calls::processes,
    ...Laravel\Calls::queue, ...Laravel\Calls::redis, ...Laravel\Calls::mail, ...Laravel\Calls::events,
    'App\Integrations\<System>\Read' => ['*', '__construct'],
], message: 'Do it in an action.', except: [Layer::actions, ...$queries]),
new LoadedRelation(except: $queries),
```

**Sensitive data** (was `Reveal` and `SensitiveData`)

```php
new ForbiddenCall('reveal', calls: ['App\Values' => ['reveal'], SensitiveParameterValue::class => ['getValue']], message: 'Pass the value on.', except: [Layer::values, Layer::integrations, Layer::casts]),
new ForbiddenType('sensitiveString', types: ['string'], names: '/(?:token|secret|password)$/i', message: 'Take a value.', except: [Layer::values, ...$sent]),
new EveryClass(new In(...$sent), must: [new NotUse([CredentialValue::class])], because: 'A secret is never given to the browser.', name: 'secretsNotSent'),
```

A value that may be opened elsewhere takes a second entry: `PhoneValue::class => ['!*']` in the first, and one of its own.

**Raw input is read in one place** (was `RequestsAreInjected` and `HeadersAreModels`)

```php
new ForbiddenCall('rawInput', calls: [
    Request::class => ['*', ...Laravel\Calls::requestMetadata], // '!path', '!method', '!user', ...
    RequestFacade::class => ['*', ...Laravel\Calls::requestMetadata],
    ParameterBag::class => ['*'],
    HeaderBag::class => ['*'],
    ResponseHeaderBag::class => ['!*'], // it extends HeaderBag
], message: 'Take the request model.', except: [FromRequest::class]),
new ForbiddenCall('requestModel', calls: ['App\Http\Requests' => ['from', '__construct']], message: 'Take it as a parameter.', except: [FromRequest::class, Layer::requests]),
new ForbiddenCall('validator', calls: ['validator', Validator::class => ['*'], Factory::class => ['*']], minArguments: 1, message: 'Validate in the request model.', except: [FromRequest::class]),
new ForbiddenCode('formRequests', classes: [FormRequest::class], message: 'Take the request model.', in: [Layer::app]),
new EveryClass(new AllOf(new In(Layer::controllers), new OfKind(Kind::Class_)), must: [new HaveParameterAttributes(['App\Http\Requests' => FromRequest::class])], because: 'A request model is injected.', name: 'requests', mayMatchNothing: true),
```

This forbids all but a short list, where the plugin lists what it forbids and misses much of it.

**A model is built in one way** (was `ModelConstruction`)

```php
new ForbiddenCall('response', calls: ['App\Http\Responses' => ['__construct']], message: 'Use from().', except: [Layer::responses]),
new CallArgument('responseArray', calls: ['App\Http\Responses' => ['from' => 0]], must: new BeWrittenAs([Array_::class]), message: 'Write the array here.', except: [Layer::responses]),
```

The folder itself must be in `except`, as `new self` and `self::from()` are now seen.

**The props of a page have a shape** (was part of `Responses`)

```php
new CallArgument('pageProps', calls: ['inertia' => 1, Inertia::class => ['render' => 1], ResponseFactory::class => ['render' => 1]], must: new BeFrom([Layer::props], attribute: Prop::class, through: ['toArray']), parameters: ['props'], message: 'Pass a props model.'),
```

**A call to an outside system** (was `ApiCall`)

```php
$system = 'App\Integrations\<System>';
$shape = [
    new HaveNoPublicMethodsBesides('__construct', '__invoke'),
    new UseOnly("$system\\<System>Client", "$system\\DataModels", 'App\Values', StreamInterface::class), // not another call
];

new OneCall('apiCall', calls: ["$system\\<System>Client" => ['*', '!messageUrl']], in: $calls, message: 'Send one request.'),
new AllowedType('apiCallTakes', builtIn: ['scalar'], classes: new AnyOf($data, new In(Layer::values), new OfKind(Kind::Enum)), message: 'Take values and DataModels.', targets: ['parameter'], in: $calls),
new AllowedType('apiCallReturns', builtIn: ['scalar'], classes: new AnyOf($data, new Named(StreamInterface::class)), message: 'Return a DataModel.', targets: ['return'], lists: true, in: $calls),
new ForbiddenCall('httpOutsideClient', calls: Laravel\Calls::http, message: 'Send it with the client.', except: ["$system\\<System>Client"]), // in place of `http` above, or both report
new ForbiddenCall('newClient', calls: ["$system\\<System>Client" => ['__construct']], message: 'Take the client in the constructor.', in: $calls),
new ClassesIn("$system\\Read", must: $shape),
new ClassesIn("$system\\Write", must: $shape),
```

`!messageUrl` takes out a method of the client that sends nothing. Without it a good call "makes 2".

**A store is reached by a query, and each makes one call** (was `Storage`). One for each store, here the cache. The session is the same with `Laravel\Calls::session`, and `sessionWrites` among what a read does not call. The database leaves out the first entry, which is `query` above.

```php
$cache = [Layer::cacheRead, Layer::cacheWrite];
$reads = ['*', '!get', '!has', '!missing', '!many'];

new ForbiddenCall('cache', calls: Laravel\Calls::cache, message: 'Ask a query.', in: [Layer::app], except: $cache),
new OneCall('cacheQuery', calls: Laravel\Calls::cache, in: $cache, message: 'Make one call to the cache.'),
new ForbiddenCall('cacheReadWrites', calls: [Cache::class => $reads, Repository::class => $reads], message: 'A read changes nothing.', in: [Layer::cacheRead]),
new ForbiddenCall('cacheStores', calls: [Cache::class => ['store', 'driver', 'tags', 'lock'], Factory::class => ['store']], message: 'Use the default store.', in: $cache),
new ForbiddenCode('cacheLogic', nodes: ForbiddenCode::logic, message: 'Decide elsewhere.', in: $cache), // today's private Storage::forbiddenSyntax
new CallArgument('cacheKey', calls: [Cache::class => ['*' => 0], Repository::class => ['*' => 0]], must: new BeCaseOf([CacheKey::class]), parameters: ['key', 'keys', 'values'], required: true, message: 'Use a case of CacheKey.', in: $cache),
new AllowedType('cacheTakes', builtIn: ['scalar', 'scalar[]'], classes: new AnyOf($data, new In(Layer::values), new OfKind(Kind::Enum)), message: 'Take values and DataModels.', targets: ['parameter'], in: $cache),
new AllowedType('cacheReturns', builtIn: ['bool'], classes: $data, message: 'Return a DataModel.', targets: ['return'], in: [Layer::cacheRead]),
new EveryClass(new In(...$cache), must: [new HaveNoPublicMethodsBesides('__construct', '__invoke')], because: 'A query does one thing.', name: 'cacheQueries', mayMatchNothing: true),
```

A read cannot be told from a write without a list, so `cacheReadWrites` is not optional. The keys of the session take two entries: `Session` with `required`, less `invalidate`, `flush`, `regenerate*` and `token`, and the function `session` without it, as `session()` takes no key.

**Configuration is injected** (was `ConfigIsInjected`)

```php
new ForbiddenCode('config', classes: [Config::class, 'Config', 'Illuminate\Config', 'Illuminate\Contracts\Config', 'Illuminate\Container\Attributes\Config'], message: 'Inject it.', except: ['App\Providers']),
new ForbiddenCall('configCall', calls: ['config', 'env'], message: 'Inject it.', except: ['App\Providers', 'config/']),
new CallArgument('configService', calls: [
    'app' => 0, 'resolve' => 0,
    Container::class => ['make' => 0, 'makeWith' => 0, 'get' => 0], // Illuminate\Contracts\Container\Container
    App::class => ['make' => 0, 'makeWith' => 0, 'get' => 0],
], must: new NotBeText(matching: '/^config$/'), parameters: ['abstract', 'name', 'id'], message: 'Inject it.', except: ['App\Providers']),
new ForbiddenText('configInViews', in: ['resources/views'], pattern: Laravel\Calls::configInText, message: 'Inject it.'), // today's pattern, made public
```

**Nothing is left from debugging** (was `NoDebuggingCalls`, which this package's own `ratify.php` uses)

```php
new ForbiddenCall('debugging', calls: ['dd', 'ddd', 'dump', 'ray', 'var_dump'], message: 'Remove it.'),
new ForbiddenCode('exit', nodes: [Exit_::class], message: 'Throw instead.'),
new RectorRule(RemoveFuncCallRector::class, ['dd', 'dump', 'ray', 'var_dump']), // to fix it
```

It does not see `$Collection->dd()`, `exit(...)`, or a call that PHPStan knows is never reached, such as `dump()` after a `return`. The last goes for every `ForbiddenCall`.

**Data models** (was `DataModels`). This package's own second test project cannot use the plugin, since it has a base class and not a trait.

```php
new EveryClass(new In(Layer::dataModels), must: [new BeOfKind(Kind::Class_)], because: '…', name: 'dataModels.kind', mayMatchNothing: true),
new EveryClass(new AllOf(new In(Layer::dataModels), new OfKind(Kind::Class_)), must: [new BeFinal, new BeReadonly, new ExtendNothing, new UseTraits([DataModel::class])], because: '…', name: 'dataModels', mayMatchNothing: true),
```

## Defects to fix regardless

Each was reproduced twice, by separate scripts, on this package as it is now.

| # | Defect | Where |
| --- | --- | --- |
| 1 | A misspelled namespace in `in`, such as `Shop\Dta`, is accepted, and the rule reports nothing | `PhpStan::refuseMissing()` reads only `mustExist` |
| 2 | A case of *another* enum with the same case name is accepted, and means the wrong folder | `PhpStan::escaped()` passes the name |
| 3 | A namespace as a key of `ForbiddenCall` is accepted and matches nothing | `Call::isOneOf()` |
| 4 | `!name` is ignored by `LiteralArgument` and `TypedArgument` | `Call::given()` |
| 5 | When the first argument is an array, a check of a *later* argument reads that array, reporting wrongly and missing what is wrong | `Call::givenAt()` |
| 6 | `ColumnString` crashes the analysis for a model that PHP cannot autoload | `ColumnStringRule::caseOf()` |
| 7 | `$Request->hasAny()`, `->cookie()` and `->headers->get()` are not reported. The list of readers is private | `RequestsAreInjected::input` |
| 8 | `response($body)` and `return $body` pass when `$body` is an array. Only written arrays are seen | `ResponseBodyRule` |
| 9 | `new Dto([...])` and `Dto::FROM([...])` are not checked for unknown keys | `SourceKeyRule` |
| 10 | In a file with several namespaces, a comment in one that is in `except` is still reported | `ForbiddenCodeRule::comments()` |

Two more:

- `InlineDecision` passes `if ($size & 1)`, `if ($size - 10)` and `if (! $size % 2)`. This was reproduced, but may be intended.
- `SensitiveData` does not pass `method` to `Reveal`, so a project whose values are not opened with `reveal()` cannot use it. Registering a `Reveal` with the right method beside it is refused, as the two differ.

**Fix 1 and 2 first.** They make any rule silently do nothing, which this package otherwise takes care to refuse.

## What is lost

| Lost | From | Advice |
| --- | --- | --- |
| The name of the variable that takes a model, and its automatic rename | `ModelConstruction`, `HeadersAreModels` | Drop. It is a convention, not architecture. `VariableRename` could live on as its own plugin |
| `return ['a' => 1]` from a controller | `Responses` | Drop. It only saw written arrays. Declare the return type |
| `$Credential->$method()` | `Reveal` | Accept |
| `Session::driver()->flush()`, as `driver()` has no type | `Storage` | Forbid `driver` |
| Private helpers in a query or API call are now allowed | `Storage`, `ApiCall` | Intended: the class still makes one call |
| `$app['config']` | `ConfigIsInjected` | Accept, or let the matcher read `$x['k']` as `offsetGet('k')` |
| `?bool` where only `bool` is allowed, and `Model\|bool`, are accepted | `ApiCall`, `Storage` | Accept |
| A query may call something else as well, such as `Str::uuid()` | `Storage` | Accept, or give it a `UseOnly` |
| `Order::findOrFail()` in place of `Order::query()->findOrFail()` | `Storage` | Accept. Forbidding it also refuses valid writes |
| A constructor that does other work | `ApiCall`, `Storage` | Accept |
| Several errors move from the call to the line of the class | `Storage`, `ApiCall` | Accept |

The larger cost is **length**. `ratify.php` grows, and a recipe that has been pasted does not improve when the package does. The constants limit this, not remove it.

## Order of work

Each step can be released alone.

1. **Fix the defects** that survive the redesign: 1, 2, 6 and 10.
2. **The matcher.** One format of `calls`, with places as keys, `!name` across keys, refusal of a key that matches nothing, and no second report in a chain. This fixes 3, 4 and 5.
3. **`CallArgument`.** Then delete `LiteralArgument`, `TypedArgument`, `RouteRegistrationRule` and `ResponseBodyRule`. Move `ColumnString`, `Routes` and `Responses` to `Laravel\`.
4. **Constants and recipes.** Delete `Reveal`, `SensitiveData`, `RequestsAreInjected`, `HeadersAreModels`, `ConfigIsInjected` and `NoDebuggingCalls`, and then `ModelConstruction`, which two of them use. This fixes 7 and 8.
5. **Selectors in the core.** This comes before `Pure`, `KnownKeys` and `AllowedType`, which take one. `Bindable::bind()` is `@internal` in ratify, and has to be public only if a selector is to bind a `<Name>`.
6. **`Pure`, `KnownKeys`, `ForbiddenOperation`, `AllowedType`, `OneCall`, `LoadedRelation`.** Then delete `ImpureNoun`, `SourceKey`, `ArithmeticOnName`, `ApiCall`, `AdapterOutsideAction`, `DataModels` and `Storage`. This fixes 9.
7. **The small changes** to `ForbiddenCode`, `ForbiddenType`, `InlineDecision`, `ReplaceFuncCall`, `ColumnString` and `ForbiddenText`. They depend on nothing after step 4.
8. **Delete the roles and layers**, which nothing reads by then.

If only part of this is done, steps 1 to 3 give the most for the least.

## Evidence

Prototypes were run over this package's own fixtures, and their reports compared with the lines marked `// report`. Nothing here is production code.

| Prototype | Result |
| --- | --- |
| `ForbiddenCall`, `CallArgument` | Same lines on 10 of 13 fixtures. Two differ by the variable names above, a `new` in unreachable code, and an untyped `$Request`. In the third, one line belongs to an entry that was not registered |
| `ForbiddenCall` for `AdapterOutsideAction` | 31 of 32 lines, with the job classes written out. The other is `LoadedRelation`'s |
| `ForbiddenCall` for `Reveal` | 7 of 8 lines |
| `Pure`, with a `Selector` | All 43 lines, and no other |
| `KnownKeys`, with a `Selector`; `ForbiddenOperation` | The marked lines exactly |
| The recipe for `ApiCall` | 14 of 16 lines, and no report on a good class. The two left are a private helper, which is intended, and a class whose constructor is reported instead. The client was listed by class, not by place |
| The recipe for `Storage`: reaching a store, and its keys | All 49 lines, and all 20 |
| The recipe for `Storage`: its queries | 42 lines. 22 at the same line, 5 moved within the method or class, 10 are `AllowedType`'s, and 5 are not reported: a private helper, `Order::findOrFail()`, `newQuery()`, and two extra public methods, which are for `HaveNoPublicMethodsBesides`. No valid class is reported |
| `AllowedType` | The lines above, with docblock lists, shapes, unions, templates and `void` |
| `BeCaseOf` | Replaces `StoreKeyRule`, with arrays of keys. Its fix gives the expected file |
| `Routes` | The marked lines exactly, on both test projects |
| `Responses` and `pageProps` | The marked lines, less the arrays that a controller returns |
| Configuration, debugging and data model recipes | Work as corrected here, with the gaps that are stated |
| The second test project, with no layers or roles | 22 of 23 lines tried, and no other. The last is for `HaveNoPublicMethodsBesides` |
| PHPStan with two workers | The same reports |
| Speed on 3,000 generated classes | `Pure` and `KnownKeys` take 3.1 s of CPU beyond PHPStan's own 33.1 s. `ImpureNoun` and `SourceKey` take 4.9 s |
| `Selector` in PHPStan | Trait, attribute, parent, `Not` and `AllOf` match correctly. It reaches a rule through the configuration |
| `Argument` objects in a rule | They reach it through the configuration, in the same way |

**Not tested:**

- The plugins as real `Preset` classes, through a `ratify.php`. The rules were built directly.
- A place as a key of `calls` in the `ApiCall` recipe itself. It worked on the second test project.
- `HaveNoPublicMethodsBesides` on the `Storage` fixtures, and `AllowedType` on one of its ten lines there (`QueryRule-options.php:46`).
- The `valuesFrom` setting of `Storage`, which should be a `CallArgument` with `BeFrom`.
- The recipes for sensitive data, raw input and building a model, as a whole. Their entries were run, or only checked to be valid.
- `ForbiddenText` with a list of folders, and the Rector entry for debugging.
- `Routes` aside, the Laravel plugins on the second test project.
- `Laravel\Calls` in a project with only some `illuminate/*` packages. The classes it lacks would be refused, and need `mayMatchNothing`.
- A place that exists but is outside PHPStan's `paths`. It passes the check, and reports nothing.
- Speed on a real project.
