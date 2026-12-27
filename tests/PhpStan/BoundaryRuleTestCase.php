<?php

namespace Tests\PhpStan;

use Illuminate\Foundation\Bootstrap\HandleExceptions;
use PhpParser\Node;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use ReflectionMethod;
use Tests\Project;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * Runs a rule over a fixture, whose lines ending in `// report` are the ones it must report.
 *
 * @extends RuleTestCase<Rule<covariant Node>>
 */
class BoundaryRuleTestCase extends RuleTestCase
{
    /** @var Rule<covariant Node> */
    private Rule $Rule;

    /** @var array<class-string, string> by the class that defines it. Each is loaded once, as doing it for every test takes longer than the tests */
    private static array $settings = [];

    /** @param  FileCheck|NodeCheck<covariant Node>|Rule<covariant Node>|string  $rule  the class of a check is taken as this project configures it, and a check applies everywhere */
    public function useRule(FileCheck|NodeCheck|Rule|string $rule): void
    {
        if (is_string($rule)) {
            /** @var list<Rule<Node>> $rules */
            $rules = self::getContainer()->getServicesByTag($rule);
            $this->Rule = new AllRules($rules);
        } else {
            $this->Rule = $rule instanceof Rule ? $rule : new PlacedRule(new Places, $rule);
        }
    }

    protected function getRule(): Rule
    {
        return $this->Rule;
    }

    /** The definition that configures the rules. Override it to test them as another project sets them up. */
    protected static function architecture(): Architecture
    {
        return Architecture::load(Project::root().'/architecture.php');
    }

    public static function getAdditionalConfigFiles(): array
    {
        $root = Project::root();

        // Pest makes a class for each file, so the class that runs would not do.
        $definedIn = new ReflectionMethod(static::class, 'architecture')->class;

        if (! isset(self::$settings[$definedIn])) {
            $Architecture = static::architecture();
            // Without the exemptions, which would turn rules off for the fixtures.
            self::$settings[$definedIn] = $Architecture->plugin(PhpStan::class)->file($Architecture, exemptions: false);
        }

        return ["$root/vendor/larastan/larastan/extension.neon", self::$settings[$definedIn]];
    }

    /** Larastan boots the application, which leaves its error handlers behind. */
    protected function tearDown(): void
    {
        HandleExceptions::flushState($this);

        parent::tearDown();
    }

    /**
     * @param  FileCheck|NodeCheck<covariant Node>|Rule<covariant Node>|string  $rule
     * @param  string  $path  the whole path of the fixture
     */
    public function assertReportsMarkedLines(FileCheck|NodeCheck|Rule|string $rule, string $path): void
    {
        $this->useRule($rule);
        // PHPStan analyses a trait through the class using it, which it has to be able to find.
        require_once $path;

        $marked = array_keys(array_filter(
            explode("\n", (string) file_get_contents($path)),
            fn (string $line): bool => str_ends_with(rtrim($line), '// report'),
        ));

        $errors = $this->gatherAnalyserErrors([$path]);
        $reported = array_values(array_unique(array_map(fn ($Error): int => (int) $Error->getLine(), $errors)));
        sort($reported);

        self::assertSame(array_map(fn (int $index): int => $index + 1, $marked), $reported, implode("\n", array_map(fn ($Error): string => $Error->getMessage(), $errors)));
    }
}
