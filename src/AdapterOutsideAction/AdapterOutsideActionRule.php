<?php

namespace Zerotoprod\RatifyPlugins\AdapterOutsideAction;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\HigherOrderCollectionProxy;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Type\TypeCombinator;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Place;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * Adapters are used only where `allowedIn` says, such as in actions, and the database is reached only by the queries. Elsewhere
 * a model may be passed along but nothing is called on it. Transactions, HTTP and clients have places of their own.
 *
 * What none of the configured layers may do is not reported, as there would be nowhere to move it.
 *
 * The cache and the session are left to another rule. Sign-in state stays with the HTTP layer. So does logging, which reports on the
 * application rather than doing its work. A value whose class is unknown cannot be judged.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class AdapterOutsideActionRule implements NodeCheck
{
    /** What Laravel's Dispatchable traits give a job or event. */
    private const array dispatching = ['dispatch', 'dispatchIf', 'dispatchUnless', 'dispatchSync', 'dispatchAfterResponse'];

    /**
     * @internal
     *
     * @param  list<string>  $allowedIn  where adapters are used, among them the calls
     * @param  list<string>  $httpAllowedIn  where HTTP and clients are used
     * @param  list<string>  $queriesAllowedIn  where the database is reached
     * @param  list<string>  $transactionsAllowedIn  where transactions are opened
     * @param  list<string>  $outside  classes that are ways out of the application, beside its own adapters
     * @param  list<string>  $functions  functions that are
     * @param  array<string, list<string>>  $configuring  methods of those classes that only configure, and reach nothing
     */
    public function __construct(
        private Boundaries $Boundaries,
        private Places $Places,
        private array $allowedIn,
        private array $httpAllowedIn,
        private array $queriesAllowedIn,
        private array $transactionsAllowedIn,
        private array $outside,
        private array $functions,
        private array $configuring,
    ) {}

    public function getNodeType(): string
    {
        // Expr rather than CallLike, which leaves out `foo(...)` and properties.
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $use = $this->adapterUse($Node, $Scope);

        if ($use === null) {
            return [];
        }

        [$description, $adapter] = $use;
        $isQuery = $adapter !== null && $this->Boundaries->isPersistence($adapter);
        $isClient = $adapter !== null && $this->Boundaries->isClient($adapter);
        $places = Place::of($Scope);
        $allowedIn = array_filter($this->placesFor($adapter, $description), $this->Places->has(...));

        if ($allowedIn === []
            || $this->Places->isIn($places, ...$allowedIn)
            // An adapter of the application's own may use others.
            || (! $isQuery && ! $isClient && array_any($places, $this->Boundaries->isService(...)))) {
            return [];
        }

        // A layer is named by its folders, and anything else is one itself.
        $names = $this->Places->describe(...$allowedIn);

        return [
            new Finding(
                $Node->getStartLine(),
                $isQuery ? "$description reaches the database outside $names." : "$description is used outside $names.",
                $isQuery ? 'queryOutsideDb' : 'adapterOutsideAction',
            ),
        ];
    }

    /** @return list<string> where the adapter belongs */
    private function placesFor(?string $adapter, string $description): array
    {
        if ($adapter === null) {
            return $this->allowedIn;
        }

        if ($this->Boundaries->isPersistence($adapter)) {
            return str_ends_with($description, '::transaction()') ? $this->transactionsAllowedIn : $this->queriesAllowedIn;
        }

        return $this->Boundaries->isClient($adapter) || $this->Boundaries->isHttp($adapter) ? $this->httpAllowedIn : $this->allowedIn;
    }

    /** @return array{string, string|null}|null what is used, and its class */
    private function adapterUse(Expr $Expr, Scope $Scope): ?array
    {
        if ($Expr instanceof PropertyFetch) {
            return $this->loadedRelation($Expr, $Scope);
        }

        $Call = Call::visited($Expr, $Scope);

        if ($Call?->on === null) {
            return $Call?->is(...$this->functions) === true ? [strtolower((string) $Call->name).'()', null] : null;
        }

        foreach ($Call->classes() as $class) {
            if ($Call->Node instanceof New_) {
                return $this->Boundaries->isAdapter($class) && ! $this->Boundaries->isPersistence($class) ? ["new $class", $class] : null;
            }

            $description = "$class::".($Call->name ?? '{dynamic}').'()';

            // A job's own static dispatch(), and its variants.
            if ($Call->on instanceof Name && $Call->is(...self::dispatching)) {
                return [$description, null];
            }

            if ($this->continuesChain($Call->on, $class) || $Call->is(...$this->configuring[$class] ?? [])) {
                continue;
            }

            if ($this->Boundaries->isAdapter($class)
                || $this->Boundaries->isA($class, HigherOrderCollectionProxy::class)
                || $this->Boundaries->isHttp($class)
                || $this->Boundaries->isAny($class, $this->outside)) {
                return [$description, $class];
            }
        }

        return null;
    }

    /** A call on the query or request another call built, which was reported where the chain began. */
    private function continuesChain(Expr|Name $target, string $class): bool
    {
        return ($target instanceof MethodCall || $target instanceof StaticCall)
            && ! $this->Boundaries->isA($class, Model::class)
            && ($this->Boundaries->isPersistence($class) || $this->Boundaries->isA($class, PendingRequest::class));
    }

    /**
     * Reading a relation as a property queries the database.
     *
     * @return array{string, string}|null
     */
    private function loadedRelation(PropertyFetch $PropertyFetch, Scope $Scope): ?array
    {
        if (! $PropertyFetch->name instanceof Identifier) {
            return null;
        }

        $loads = array_any(
            TypeCombinator::removeNull($Scope->getType($PropertyFetch))->getObjectClassNames(),
            fn (string $class): bool => $this->Boundaries->isA($class, Model::class) || $this->Boundaries->isA($class, EloquentCollection::class),
        );

        if (! $loads) {
            return null;
        }

        foreach (TypeCombinator::removeNull($Scope->getType($PropertyFetch->var))->getObjectClassNames() as $class) {
            if ($this->Boundaries->isA($class, Model::class)) {
                return ["$class::\${$PropertyFetch->name->toString()}", $class];
            }
        }

        return null;
    }
}
