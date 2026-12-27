<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use Pest\Arch\Support\UserDefinedFunctions;
use Zerotoprod\Ratify\Checker;
use Zerotoprod\Ratify\DisabledRule;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\OwnsRules;
use Zerotoprod\Ratify\Ratify;

/** Pest's arch tests. register() registers those of what is asked of classes, and each ArchTest. A project registers the preset that has a name here itself. */
final readonly class PestArch implements Checker, OwnsRules
{
    public const string phpPreset = 'arch.preset.php';

    public function key(): string
    {
        return 'pest';
    }

    public function settings(Ratify $Ratify): array
    {
        // Asked for here too, so that two of one name are refused wherever the definition is shown.
        return ['tests' => array_keys(self::tests($Ratify))];
    }

    public function reads(): array
    {
        return [ArchTest::class];
    }

    public function canCheck(Expectation $Expectation, Ratify $Ratify): bool
    {
        return Expectations::translates($Expectation);
    }

    public function looksAt(string $path): bool
    {
        return true;
    }

    public function owns(string $rule, Ratify $Ratify): bool
    {
        return $rule === self::phpPreset || isset(self::tests($Ratify)[$rule]);
    }

    /** Registers the tests of a definition: those of what it asks of classes, and each ArchTest. */
    public static function register(Ratify $Ratify): void
    {
        RuleTests::register($Ratify);

        foreach (self::tests($Ratify) as $ArchTest) {
            $ArchTest->register($Ratify);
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
    public static function tests(Ratify $Ratify): array
    {
        $tests = [];

        foreach ($Ratify->all(ArchTest::class) as $ArchTest) {
            $key = $ArchTest->key();
            $key !== self::phpPreset && ! isset($tests[$key]) || throw new InvalidArgumentException("Two arch tests are named $key. Rename one.");
            $tests[$key] = $ArchTest;
        }

        return $tests;
    }

    /** @return list<string> where an arch test is off, as whole paths */
    public function offPaths(Ratify $Ratify, string $rule): array
    {
        return array_values(array_map(
            fn (DisabledRule $Off): string => "$Ratify->root/$Off->path",
            array_filter($Ratify->disabledRulesFor($this), fn (DisabledRule $Off): bool => $Off->rule === $rule),
        ));
    }

    /**
     * What a test is to ignore, as Pest needs it. It matches by prefix, so a folder ends with `\`.
     *
     * @return list<string>
     */
    public function ignored(Ratify $Ratify, string $rule): array
    {
        $ignored = [];

        foreach ($Ratify->disabledRulesFor($this) as $Off) {
            if ($Off->rule !== $rule) {
                continue;
            }

            // The arch tests look at nothing outside the folders of source.
            foreach ($Ratify->Source->roots as $namespace => $root) {
                if (str_starts_with("$Off->path/", "$root/")) {
                    $name = rtrim($namespace.'\\'.str_replace('/', '\\', (string) preg_replace('/\.php$/', '', substr($Off->path, strlen($root) + 1))), '\\');
                    $ignored[] = $name.(is_dir("$Ratify->root/$Off->path") ? '\\' : '');
                }
            }
        }

        return $ignored;
    }
}
