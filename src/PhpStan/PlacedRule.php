<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * The one rule that PHPStan sees. It asks a check only where that applies, and reports what it finds.
 *
 * @implements Rule<Node>
 *
 * @internal
 */
final class PlacedRule implements Rule
{
    /** @var array<string, bool> whether it applies, by the names of the place, as the patterns are asked for every node */
    private array $applies = [];

    /** @var array<string, string|null> the tag of the place that a finding is in, by the names of that place */
    private array $tags = [];

    /**
     * @param  FileCheck|NodeCheck<covariant Node>  $Check
     * @param  list<string>|null  $in  the only places it is about, as Places takes them. Everywhere without it
     * @param  list<string>  $except  places it is not about, among them those that are exempt
     * @param  list<string>  $owners  places it is not about because they own what it forbids. They are left out of `applies()` only, so none is accounted for
     * @param  string  $identifier  that of a finding without one
     * @param  string  $prefix  what each identifier begins with
     * @param  string|null  $tip  a line of advice under each message
     * @param  list<array{string, string}>  $accounted  each place that findings in it are accounted for, as the place and the tag of its exemption, the most specific first
     *
     * @throws InvalidArgumentException when a path of `in` does not exist. An `except` whose path is not there is reported by PHPStan,
     *                                  as an ignore that matches nothing.
     */
    public function __construct(
        private readonly Places $Places,
        private readonly FileCheck|NodeCheck $Check,
        private readonly ?array $in = null,
        private readonly array $except = [],
        private readonly array $owners = [],
        private readonly string $identifier = 'rule',
        private readonly string $prefix = 'app',
        private readonly ?string $tip = null,
        private readonly array $accounted = [],
    ) {
        // Only `in` is refused when its path is not there. An `except` that names one is reported by PHPStan, not refused.
        $Places->assertExist($in ?? []);
    }

    public function getNodeType(): string
    {
        return $this->Check instanceof FileCheck ? FileNode::class : $this->Check->getNodeType();
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $findings = [];

        foreach ($this->findings($node, $scope) as $Finding) {
            // One error for what is said twice of a line, whose fixes are applied together or not at all.
            $findings["$Finding->identifier:$Finding->line:$Finding->message"][] = $Finding;
        }

        return array_values(array_map($this->error(...), $findings));
    }

    /** @return array<Finding> */
    private function findings(Node $Node, Scope $Scope): array
    {
        if ($this->Check instanceof NodeCheck) {
            // A class without a name is judged with the one that holds it, and is not itself what a folder holds.
            // @phpstan-ignore phpstanApi.instanceofAssumption
            $isUnnamed = $Node instanceof InClassNode && $Node->getClassReflection()->isAnonymous();
            /** @var NodeCheck<Node> $Check which PHPStan gives the nodes it asks for alone */
            $Check = $this->Check;

            $names = Place::of($Scope);

            return $isUnnamed || ! $this->applies($names) ? [] : $this->tagged($Check->findings($Node, $Scope), $names);
        }

        /** @var FileNode $Node */
        $findings = [];

        foreach (self::namespaces($Node) as [$namespace, $nodes]) {
            $names = Place::among($nodes, $namespace, $Scope->getFile());

            if ($this->applies($names)) {
                array_push($findings, ...$this->tagged($this->Check->findings($nodes, $namespace, $Scope), $names));
            }
        }

        return $findings;
    }

    /**
     * A finding in a place that is accounted for is the exemption's, and not the rule's: it gets the tag of that place, and no fix,
     * so that `phpstan analyse --fix` cannot change a file that is exempt.
     *
     * @param  array<Finding>  $findings
     * @param  list<string>  $names
     * @return array<Finding>
     */
    private function tagged(array $findings, array $names): array
    {
        $tag = $this->tagOf($names);

        return $tag === null ? $findings : array_map(fn (Finding $Finding): Finding => new Finding($Finding->line, $Finding->message, $tag), $findings);
    }

    /** @param  list<string>  $names */
    private function tagOf(array $names): ?string
    {
        $key = implode('|', $names);

        // A null is a result too, so the cache is read with array_key_exists, not with ??=.
        if (! array_key_exists($key, $this->tags)) {
            $this->tags[$key] = null;

            foreach ($this->accounted as [$place, $tag]) {
                if ($this->Places->isIn($names, $place)) {
                    $this->tags[$key] = $tag;
                    break;
                }
            }
        }

        return $this->tags[$key];
    }

    /** @param  list<string>  $names */
    private function applies(array $names): bool
    {
        return $this->applies[implode('|', $names)] ??= ($this->in === null || $this->Places->isIn($names, ...$this->in)) && ! $this->Places->isIn($names, ...$this->except, ...$this->owners);
    }

    /** @param  non-empty-list<Finding>  $findings */
    private function error(array $findings): IdentifierRuleError
    {
        [$First] = $findings;
        $RuleErrorBuilder = RuleErrorBuilder::message($First->message)->identifier("$this->prefix.".($First->identifier ?? $this->identifier))->line($First->line);

        if ($this->tip !== null) {
            $RuleErrorBuilder->tip($this->tip);
        }

        foreach (array_merge(...array_column($findings, 'replacements')) as [$Node, $Replacement]) {
            $RuleErrorBuilder->fixNode($Node, fn (): Node => $Replacement);
        }

        return $RuleErrorBuilder->build();
    }

    /** @return list<array{string, array<Node>}> each namespace of the file and what it holds */
    private static function namespaces(FileNode $FileNode): array
    {
        $namespaces = array_values(array_filter($FileNode->getNodes(), fn (Node $Node): bool => $Node instanceof Namespace_));

        // Nothing but a declare() may stand beside a namespace.
        return $namespaces === [] ? [['', $FileNode->getNodes()]] : array_map(fn (Namespace_ $Namespace): array => [(string) $Namespace->name, $Namespace->stmts], $namespaces);
    }
}
