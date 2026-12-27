<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use Pest\Arch\Support\UserDefinedFunctions;
use Zerotoprod\Ratify\Adapter;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Coverage;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\OwnsRules;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Shape;
use Zerotoprod\RatifyPlugins\Leaf;

/** Pest's arch tests. register() registers those of the folders, the rules and each ArchTest. A project registers the preset that has a name here itself. */
final readonly class PestArch implements Adapter, OwnsRules
{
    use Leaf;

    public const string phpPreset = 'arch.preset.php';

    public function key(): string
    {
        return 'pest';
    }

    public function settings(Architecture $Architecture): array
    {
        return ['tests' => self::tests($Architecture)];
    }

    public function reads(): array
    {
        return [ArchTest::class, Coverage::class, Rule::class, Shape::class];
    }

    public function supports(Rule $Rule, Expectation $Expectation): bool
    {
        return Expectations::translates($Expectation);
    }

    public function exclusions(): array
    {
        return [];
    }

    public function owns(string $rule, Architecture $Architecture): bool
    {
        return $rule === self::phpPreset || isset(self::tests($Architecture)[$rule]);
    }

    /** Registers the tests of a definition: those of the folders and the rules, and each ArchTest. */
    public static function register(Architecture $Architecture): void
    {
        RuleTests::register($Architecture);

        foreach (self::tests($Architecture) as $ArchTest) {
            $ArchTest->register($Architecture);
        }
    }

    /**
     * Has Pest list the functions of the project now. It checks those of a namespace too, and keeps the list from when it is first
     * asked. Call this in tests/Pest.php, as the PHPStan tests load fixtures that declare some in the folders of the project.
     */
    public static function listFunctions(): void
    {
        UserDefinedFunctions::get();
    }

    /**
     * @return array<string, ArchTest> each by its key
     *
     * @throws InvalidArgumentException when two of different kinds have one key, as an exemption for one would be for both
     */
    public static function tests(Architecture $Architecture): array
    {
        $tests = [];

        foreach ($Architecture->PluginSet->read(ArchTest::class) as $ArchTest) {
            $key = $ArchTest->key();
            $key !== self::phpPreset && ! isset($tests[$key]) || throw new InvalidArgumentException("Two arch tests are named $key. Rename one.");
            $tests[$key] = $ArchTest;
        }

        return $tests;
    }

    /**
     * What a test is to ignore, as Pest needs it. It matches by prefix, so a folder ends with `\`.
     *
     * @return list<string>
     */
    public function ignored(Architecture $Architecture, string $rule): array
    {
        $Shapes = $Architecture->Shapes;
        // The arch tests look at nothing outside this folder.
        $paths = array_filter($Architecture->exempt($this)[$rule] ?? [], fn (string $path): bool => str_starts_with("$path/", $Shapes->directory($Shapes->namespace).'/'));

        return array_values(array_map(fn (string $path): string => $Shapes->namespaceOf($path).(is_dir($path) ? '\\' : ''), $paths));
    }
}
