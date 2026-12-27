<?php

namespace Zerotoprod\RatifyPlugins\ApiCall;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Signature;

/**
 * A class in the `calls` layer sends one request. What else it may name is for the `UseOnly` of its folder to say.
 *
 * It takes the client of its system in its constructor, which does nothing else, and calls it once, outside any loop or closure. It takes values and DataModels, and returns a DataModel, a list of them, a scalar or one of `results`.
 *
 * Without `classes.client` the constructor is not checked, and without `classes.dataModel` neither are the types.
 *
 * @implements NodeCheck<InClassNode>
 */
final readonly class ApiCallRule implements NodeCheck
{
    /** Code that runs what is in it more than once, or later. */
    private const array repeating = [
        Stmt\For_::class, Stmt\Foreach_::class, Stmt\While_::class, Stmt\Do_::class,
        Expr\Closure::class, Expr\ArrowFunction::class,
    ];

    /**
     * @internal
     *
     * @param  string  $method  the one method of a call
     * @param  list<string>  $dependencies  classes its constructor may take beside the client. Using one is not a request
     * @param  list<string>  $results  classes it may return beside a DataModel
     */
    public function __construct(
        private Boundaries $Boundaries,
        private Signature $Signature,
        private string $method,
        private array $dependencies,
        private array $results,
    ) {}

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $ClassReflection = $Node->getClassReflection();

        $Class = $Node->getOriginalNode();
        $ClassMethod = $Class->getMethod($this->method);
        $others = array_filter($Class->getMethods(), fn (Stmt\ClassMethod $Method): bool => ! in_array($Method->name->toLowerString(), ['__construct', strtolower($this->method)], true));

        if ($ClassMethod === null || $others !== []) {
            return [$this->error("A call declares $this->method(), a constructor and no other method.", $Class->getStartLine())];
        }

        return [
            ...$this->dependencies($ClassReflection, $Class->getStartLine()),
            ...$this->signature($ClassReflection, $ClassMethod->getStartLine()),
            ...$this->construction($Class->getMethod('__construct')),
            ...$this->detours($Class, $Scope),
            ...$this->requests($ClassReflection, $Class, $ClassMethod),
        ];
    }

    /** @return list<Finding> */
    private function dependencies(ClassReflection $ClassReflection, int $line): array
    {
        $clients = $this->Boundaries->clientsOf($ClassReflection->getName());

        if ($clients === [] || ! $ClassReflection->hasConstructor()) {
            return [];
        }

        foreach ($ClassReflection->getConstructor()->getVariants()[0]->getParameters() as $ParameterReflection) {
            $classes = $ParameterReflection->getType()->getObjectClassNames();

            if (count($classes) !== 1 || (! in_array($classes[0], $clients, true) && ! $this->Boundaries->isAny($classes[0], $this->dependencies))) {
                return [$this->error('A call depends on the client of its system alone.', $line)];
            }
        }

        return [];
    }

    /**
     * A constructor that does something could send a request of its own.
     *
     * @return list<Finding>
     */
    private function construction(?Stmt\ClassMethod $Constructor): array
    {
        return $Constructor === null || ($Constructor->stmts ?? []) === []
            ? []
            : [$this->error('The constructor of a call takes its client, and does nothing else.', $Constructor->getStartLine())];
    }

    /**
     * Requests that are sent past the client it takes: with one that it makes, or with the HTTP client of Laravel.
     *
     * @return list<Finding>
     */
    private function detours(Stmt\ClassLike $ClassLike, Scope $Scope): array
    {
        $isDetour = function (Expr\CallLike $CallLike) use ($Scope): bool {
            $Call = Call::of($CallLike, $Scope);

            // A client may itself extend one of HTTP, and its static methods send nothing.
            return $Call?->on instanceof Name && array_any(
                $Call->classes(),
                fn (string $class): bool => $this->Boundaries->isClient($class) ? $CallLike instanceof Expr\New_ : $this->Boundaries->isHttp($class),
            );
        };

        return array_values(array_map(
            fn (Expr\CallLike $CallLike): Finding => $this->error('A call sends its request through the client that it takes.', $CallLike->getStartLine()),
            array_filter(new NodeFinder()->findInstanceOf([$ClassLike], Expr\CallLike::class), $isDetour),
        ));
    }

    /**
     * A request is a method called on the client, or on any property that is not one of the other dependencies.
     *
     * @return list<Finding>
     */
    private function requests(ClassReflection $ClassReflection, Stmt\ClassLike $ClassLike, Stmt\ClassMethod $ClassMethod): array
    {
        $NodeFinder = new NodeFinder;
        $isFetch = fn (Node $Node): bool => $Node instanceof Expr\PropertyFetch && $this->isThis($Node->var) && ! $this->isOther($ClassReflection, $Node);
        $isRequest = fn (Node $Node): bool => $Node instanceof Expr\MethodCall
            && $isFetch($Node->var)
            && ! $Node->isFirstClassCallable();

        $requests = $NodeFinder->find([$ClassMethod], $isRequest);
        $errors = [];

        if (count($requests) !== 1) {
            $errors[] = $this->error('A call sends one request. This sends '.count($requests).'.', $ClassLike->getStartLine());
        }

        $fetches = $NodeFinder->find([$ClassLike], $isFetch);

        if (count($fetches) !== count($requests)) {
            $errors[] = $this->error('A call uses its client only to send the request.', $ClassLike->getStartLine());
        }

        foreach ($NodeFinder->find([$ClassLike], fn (Node $Node): bool => in_array($Node::class, self::repeating, true)) as $Repeating) {
            if ($NodeFinder->findFirst([$Repeating], $isRequest) !== null) {
                $errors[] = $this->error('A call does not send its request from a loop or closure.', $Repeating->getStartLine());
            }
        }

        return $errors;
    }

    private function isThis(Expr $Expr): bool
    {
        return $Expr instanceof Expr\Variable && $Expr->name === 'this';
    }

    /** Whether the property holds one of the dependencies allowed beside the client. */
    private function isOther(ClassReflection $ClassReflection, Expr\PropertyFetch $PropertyFetch): bool
    {
        $name = $PropertyFetch->name instanceof Identifier ? $PropertyFetch->name->toString() : '';
        $classes = $ClassReflection->hasNativeProperty($name) ? $ClassReflection->getNativeProperty($name)->getReadableType()->getObjectClassNames() : [];

        return $classes !== [] && array_all($classes, fn (string $class): bool => $this->Boundaries->isAny($class, $this->dependencies));
    }

    /** @return list<Finding> */
    private function signature(ClassReflection $ClassReflection, int $line): array
    {
        $errors = array_map(
            fn (string $parameter): Finding => $this->error("A call takes values and DataModels, not \$$parameter.", $line),
            $this->Signature->wrongParameters($ClassReflection, $this->method),
        );
        $Type = $this->Signature->returns($ClassReflection, $this->method);

        return $this->Signature->isResult($Type) || $this->Signature->isOneOf($Type, ['scalar', ...$this->results])
            ? $errors
            : [...$errors, $this->error(implode(' or ', ['A call returns a DataModel, a list of them, a scalar', ...$this->results]).'.', $line)];
    }

    private function error(string $message, int $line): Finding
    {
        return new Finding($line, $message);
    }
}
