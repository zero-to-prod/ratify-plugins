<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use InvalidArgumentException;
use Rector\Config\RectorConfig;
use Rector\Configuration\RectorConfigBuilder;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Contract\Rector\RectorInterface;
use Zerotoprod\Ratify\Checker;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations as Expected;
use Zerotoprod\Ratify\Fixer;
use Zerotoprod\Ratify\OwnsRules;
use Zerotoprod\Ratify\Paths;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Requirement;
use Zerotoprod\Ratify\Subject;

/**
 * Rector, which writes what it can of the rules that are to be fixed. rector.php returns what configure() does.
 *
 * @phpstan-import-type Written from FolderShapeRector
 */
final readonly class Rector implements Checker, Fixer, OwnsRules
{
    private Paths $Paths;

    /** @param  list<string>  $paths  from the root */
    public function __construct(private array $paths)
    {
        $this->Paths = new Paths($this->paths);
    }

    public function key(): string
    {
        return 'rector';
    }

    public function settings(Ratify $Ratify): array
    {
        return ['paths' => $this->paths];
    }

    public function reads(): array
    {
        return [RectorRule::class, RectorSet::class];
    }

    /**
     * What it says that it checks is what no other tool does: a dry run of it fails for what it would write. configure()
     * refuses one that is not to be fixed, as nothing would then check it.
     */
    public function canCheck(Expectation $Expectation, Ratify $Ratify): bool
    {
        return $Expectation instanceof Expected\HaveParameterAttributes || $Expectation instanceof Expected\OrderParametersBy;
    }

    public function canFix(Expectation $Expectation, Ratify $Ratify): bool
    {
        return $Expectation instanceof Expected\BeFinal || $Expectation instanceof Expected\BeReadonly
            || $Expectation instanceof Expected\UseTraits || $Expectation instanceof Expected\HaveAttributes
            || $this->canCheck($Expectation, $Ratify);
    }

    public function looksAt(string $path): bool
    {
        return $this->Paths->contains($path);
    }

    public function owns(string $rule, Ratify $Ratify): bool
    {
        return is_a($rule, RectorInterface::class, true);
    }

    /** @throws InvalidArgumentException when a rule that takes no configuration has one, or what only Rector checks is not to be fixed */
    public function configure(Ratify $Ratify): RectorConfigBuilder
    {
        $unfixed = array_find($Ratify->allChecksFor($this)->requirements, fn (Requirement $Bound): bool => ! $Bound->mayAutoFix);
        $unfixed === null || throw new InvalidArgumentException("Nothing checks $unfixed->rule, as only Rector does, by fixing it, and it is not to be fixed.");
        $rules = self::rules($Ratify);
        $RectorConfigBuilder = RectorConfig::configure()
            ->withPaths(array_map(fn (string $path): string => "$Ratify->root/$path", $this->paths))
            ->withSkip($this->skip($Ratify))
            ->withRules(array_keys(array_filter($rules, fn (array $configuration): bool => $configuration === [])))
            ->withSets(self::sets($Ratify));
        $classes = $this->classes($Ratify);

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
     * What FolderShapeRector takes as its CLASSES: what each class is asked that is to be fixed, without what is exempt.
     *
     * @return array<string, Written>
     */
    public function classes(Ratify $Ratify): array
    {
        $bounds = array_merge([], ...array_map(fn (Subject $Subject): array => $Ratify->fixesFor($this, $Subject), $Ratify->Subjects->all()));
        $classes = [];

        foreach ($bounds as $Bound) {
            $class = $Bound->Subject->class;
            $Expectation = $Bound->Expectation;

            if ($class === null) {
                continue;
            }

            if ($Expectation instanceof Expected\BeFinal) {
                $classes[$class]['final'] = true;
            }

            if ($Expectation instanceof Expected\BeReadonly) {
                $classes[$class]['readonly'] = true;
            }

            if ($Expectation instanceof Expected\UseTraits) {
                $classes[$class]['traits'] = self::joined($classes[$class]['traits'] ?? [], $Expectation->values);
            }

            if ($Expectation instanceof Expected\HaveAttributes) {
                $classes[$class]['attributes'] = self::joined($classes[$class]['attributes'] ?? [], $Expectation->values);
            }

            if ($Expectation instanceof Expected\HaveParameterAttributes) {
                // One entry for each, as one map would lose an attribute when two rules have one namespace.
                $classes[$class]['parameters']['inject'][] = $Expectation->values;
            }

            if ($Expectation instanceof Expected\OrderParametersBy) {
                $classes[$class]['parameters']['order'] = self::joined($classes[$class]['parameters']['order'] ?? [], $Expectation->values);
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
    public function skip(Ratify $Ratify): array
    {
        $exempt = [];

        foreach ($Ratify->disabledRulesFor($this) as $Off) {
            $exempt[$Off->rule][] = "$Ratify->root/$Off->path";
        }

        return [...array_map(fn (string $path): string => "$Ratify->root/$path", $Ratify->skippedPaths()), ...$exempt];
    }

    /** @return array<class-string<RectorInterface>, array<array-key, mixed>> the configuration of each */
    private static function rules(Ratify $Ratify): array
    {
        $rules = [];

        foreach ($Ratify->all(RectorRule::class) as $RectorRule) {
            $rules[$RectorRule->class] = $RectorRule->configuration;
        }

        return $rules;
    }

    /** @return list<string> */
    private static function sets(Ratify $Ratify): array
    {
        return array_map(fn (RectorSet $RectorSet): string => $RectorSet->file, $Ratify->all(RectorSet::class));
    }
}
