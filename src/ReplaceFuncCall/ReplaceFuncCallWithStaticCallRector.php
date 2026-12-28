<?php

namespace Zerotoprod\RatifyPlugins\ReplaceFuncCall;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Exception\Configuration\InvalidConfigurationException;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Zerotoprod\RatifyPlugins\Rector\ImportsClasses;

/**
 * Replaces a call to a function with a call to a static method that means it. Each of REPLACEMENTS is a Replacement.
 *
 * The first that fits is used. A call inside the class itself is left alone, as is one that would lose an argument.
 * Configure it once: Rector replaces REPLACEMENTS when it is configured again.
 */
final class ReplaceFuncCallWithStaticCallRector extends AbstractRector implements ConfigurableRectorInterface
{
    use ImportsClasses;

    public const string REPLACEMENTS = 'replacements';

    /** @var list<Replacement> */
    private array $replacements = [];

    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    /** @param  array<mixed>  $configuration */
    public function configure(array $configuration): void
    {
        $unknown = array_diff(array_keys($configuration), [self::REPLACEMENTS]);
        $unknown === [] || throw new InvalidConfigurationException('Unknown: '.implode(', ', $unknown).'.');

        $replacements = [];

        foreach ((array) ($configuration[self::REPLACEMENTS] ?? []) as $Replacement) {
            $Replacement instanceof Replacement || throw new InvalidConfigurationException('Each replacement is a Replacement.');
            $unknown = array_diff([...array_keys($Replacement->where), ...$Replacement->pass ?? []], $this->parametersOf($Replacement->function));
            $unknown === [] || throw new InvalidConfigurationException("$Replacement->function() has no parameter named: ".implode(', ', $unknown).'.');
            $replacements[] = $Replacement;
        }

        $this->replacements = $replacements;
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [FuncCall::class];
    }

    /** @param  FuncCall  $node */
    public function refactor(Node $node): ?StaticCall
    {
        foreach ($this->replacements as $Replacement) {
            if (! $this->isName($node, $Replacement->function) || $this->isWithin($node, $Replacement->class)) {
                continue;
            }

            $arguments = $this->argumentsFor($node, $Replacement);

            if ($arguments !== null) {
                return new StaticCall($this->nameOf($Replacement->class), $Replacement->method, $arguments);
            }
        }

        return null;
    }

    /**
     * What to pass on, or null when the replacement does not fit the call.
     *
     * @return list<Arg>|null
     */
    private function argumentsFor(FuncCall $FuncCall, Replacement $Replacement): ?array
    {
        $parameters = $this->parametersOf($Replacement->function);
        $given = [];

        foreach ($FuncCall->getRawArgs() as $position => $Arg) {
            $name = $Arg instanceof Arg && ! $Arg->unpack ? $Arg->name?->toString() ?? $parameters[$position] ?? null : null;

            // Not a call, unpacked, or one of many that a variadic takes.
            if (! $Arg instanceof Arg || $name === null) {
                return null;
            }

            $given[$name] = $Arg->value;
        }

        $where = $Replacement->where;

        foreach ($where as $name => $value) {
            if (! isset($given[$name]) || ! $this->isLiteral($given[$name], $value)) {
                return null;
            }
        }

        $rest = array_values(array_diff($parameters, array_keys($where)));
        // The optional ones at the end need not be given.
        $pass = $Replacement->pass ?? array_slice($rest, 0, count(array_intersect($rest, array_keys($given))));

        if (array_diff($pass, array_keys($given)) !== [] || array_diff(array_keys($given), array_keys($where), $pass) !== []) {
            return null;
        }

        return array_map(fn (string $name): Arg => new Arg($given[$name]), $pass);
    }

    /** Only what is written as the literal. A constant with its value may mean something else. */
    private function isLiteral(Expr $Expr, mixed $value): bool
    {
        $Unsigned = $Expr instanceof Expr\UnaryMinus ? $Expr->expr : $Expr;

        if (! $Unsigned instanceof Scalar\String_ && ! $Unsigned instanceof Scalar\Int_ && ! $Unsigned instanceof Scalar\Float_
            && ! ($Unsigned instanceof Expr\ConstFetch && in_array($Unsigned->name->toLowerString(), ['true', 'false', 'null'], true))) {
            return false;
        }

        return $this->getType($Expr)->getConstantScalarValues() === [$value];
    }

    private function isWithin(FuncCall $FuncCall, string $class): bool
    {
        return strcasecmp(ScopeFetcher::fetch($FuncCall)->getClassReflection()?->getName() ?? '', ltrim($class, '\\')) === 0;
    }

    /** @return list<string> */
    private function parametersOf(string $function): array
    {
        $Name = new FullyQualified($function);
        $this->reflectionProvider->hasFunction($Name, null) || throw new InvalidConfigurationException("There is no function $function().");

        return array_map(
            fn ($Parameter): string => $Parameter->getName(),
            $this->reflectionProvider->getFunction($Name, null)->getVariants()[0]->getParameters(),
        );
    }
}
