<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use InvalidArgumentException;
use Rector\Config\RectorConfig;
use Rector\Configuration\RectorConfigBuilder;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Contract\Rector\RectorInterface;
use Zerotoprod\Ratify\Adapter;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations as Expected;
use Zerotoprod\Ratify\OwnsRules;
use Zerotoprod\Ratify\Resolution;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Shape;
use Zerotoprod\RatifyPlugins\Leaf;

/**
 * Rector, which writes what it can of the rules that are to be fixed. rector.php returns what configure() does.
 *
 * @phpstan-import-type Written from FolderShapeRector
 */
final readonly class Rector implements Adapter, OwnsRules
{
    use Leaf;

    /** @param  list<string>  $paths  from the root */
    public function __construct(private array $paths) {}

    public function key(): string
    {
        return 'rector';
    }

    public function settings(Architecture $Architecture): array
    {
        return ['paths' => $this->paths, 'rules' => self::rules($Architecture), 'sets' => self::sets($Architecture)];
    }

    public function reads(): array
    {
        return [RectorRule::class, RectorSet::class, Rule::class, Shape::class];
    }

    /**
     * It checks only what no other tool does, and only where it writes. What it writes of the rest it does not claim, as it says
     * nothing of what it leaves alone.
     */
    public function supports(Rule $Rule, Expectation $Expectation): bool
    {
        return $Rule->fix && ($Expectation instanceof Expected\ParametersInjected || $Expectation instanceof Expected\ParametersOrdered);
    }

    public function exclusions(): array
    {
        return [];
    }

    public function owns(string $rule, Architecture $Architecture): bool
    {
        return is_a($rule, RectorInterface::class, true);
    }

    /** @throws InvalidArgumentException when a rule that takes no configuration has one */
    public function configure(Architecture $Architecture): RectorConfigBuilder
    {
        $rules = self::rules($Architecture);
        $RectorConfigBuilder = RectorConfig::configure()
            ->withPaths(array_map(fn (string $path): string => "$Architecture->root/$path", $this->paths))
            ->withSkip($this->skip($Architecture))
            ->withRules(array_keys(array_filter($rules, fn (array $configuration): bool => $configuration === [])))
            ->withSets(self::sets($Architecture));
        $classes = $this->classes($Architecture);

        if ($classes !== []) {
            $RectorConfigBuilder->withConfiguredRule(FolderShapeRector::class, [FolderShapeRector::CLASSES => $classes]);
        }

        foreach (array_filter($rules) as $rule => $configuration) {
            is_subclass_of($rule, ConfigurableRectorInterface::class) || throw new InvalidArgumentException("$rule takes no configuration.");
            $RectorConfigBuilder->withConfiguredRule($rule, $configuration);
        }

        return $RectorConfigBuilder;
    }

    /**
     * What FolderShapeRector takes as its CLASSES: what each class is asked by the rules that are to be fixed, without what a
     * `rule:` exemption takes out.
     *
     * @return array<string, Written>
     */
    public function classes(Architecture $Architecture): array
    {
        $Resolution = new Resolution(
            array_values(array_filter($Architecture->allRules(), fn (Rule $Rule): bool => $Rule->fix)),
            $Architecture->Subjects->all(),
            $Architecture->exemptedRules(),
        );
        $classes = [];

        foreach ($Resolution->bound() as $Bound) {
            $class = $Bound->Subject->class;
            $Expectation = $Bound->Expectation;

            if ($class === null) {
                continue;
            }

            if ($Expectation instanceof Expected\IsFinal) {
                $classes[$class]['final'] = true;
            }

            if ($Expectation instanceof Expected\IsReadonly) {
                $classes[$class]['readonly'] = true;
            }

            if ($Expectation instanceof Expected\UsesTraits) {
                $classes[$class]['traits'] = self::joined($classes[$class]['traits'] ?? [], $Expectation->classes);
            }

            if ($Expectation instanceof Expected\HasAttributes) {
                $classes[$class]['attributes'] = self::joined($classes[$class]['attributes'] ?? [], $Expectation->classes);
            }

            if ($Expectation instanceof Expected\ParametersInjected) {
                $classes[$class]['parameters']['inject'] = [...$classes[$class]['parameters']['inject'] ?? [], ...$Expectation->inject];
            }

            if ($Expectation instanceof Expected\ParametersOrdered) {
                $classes[$class]['parameters']['order'] = self::joined($classes[$class]['parameters']['order'] ?? [], $Expectation->attributes);
            }
        }

        ksort($classes, SORT_STRING);
        // So that what is written of a class does not depend on the names of the rules.
        array_walk($classes, fn (array &$asked): bool => ksort($asked));

        /** @var array<string, Written> $classes */
        return $classes;
    }

    /**
     * @param  list<string>  $first
     * @param  list<string>  $then
     * @return list<string> each once, in the order that they are asked
     */
    private static function joined(array $first, array $then): array
    {
        return array_values(array_unique([...$first, ...$then]));
    }

    /** @return array<int|string, string|list<string>> what is planted, and the paths that each rule is off in */
    public function skip(Architecture $Architecture): array
    {
        return [...array_merge([], ...array_map($Architecture->paths(...), $Architecture->planted)), ...$Architecture->exempt($this)];
    }

    /** @return array<class-string<RectorInterface>, array<array-key, mixed>> the configuration of each */
    private static function rules(Architecture $Architecture): array
    {
        $rules = [];

        foreach ($Architecture->PluginSet->read(RectorRule::class) as $RectorRule) {
            $rules[$RectorRule->class] = $RectorRule->configuration;
        }

        return $rules;
    }

    /** @return list<string> */
    private static function sets(Architecture $Architecture): array
    {
        return array_map(fn (RectorSet $RectorSet): string => $RectorSet->file, $Architecture->PluginSet->read(RectorSet::class));
    }
}
