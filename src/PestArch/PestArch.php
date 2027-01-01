<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use Pest\Arch\Support\UserDefinedFunctions;
use WeakMap;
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
        /** @var WeakMap<Ratify, array<string, ArchTest>> $tests */
        static $tests = new WeakMap;

        if (isset($tests[$Ratify])) {
            return $tests[$Ratify];
        }

        $found = [];

        foreach ($Ratify->all(ArchTest::class) as $ArchTest) {
            $key = $ArchTest->key();
            $key !== self::phpPreset && ! isset($found[$key]) || throw new InvalidArgumentException("Two arch tests are named $key. Rename one.");
            $found[$key] = $ArchTest;
        }

        return $tests[$Ratify] = $found;
    }

    /** @return list<DisabledRule> */
    private function disabledRules(Ratify $Ratify): array
    {
        /** @var WeakMap<Ratify, list<DisabledRule>> $disabled */
        static $disabled = new WeakMap;

        if (isset($disabled[$Ratify])) {
            return $disabled[$Ratify];
        }

        return $disabled[$Ratify] = $Ratify->disabledRulesFor($this);
    }

    /** @return list<DisabledRule> where an arch test is off, as each exemption of it */
    public function offRules(Ratify $Ratify, string $rule): array
    {
        return array_values(array_filter($this->disabledRules($Ratify), fn (DisabledRule $Off): bool => $Off->rule === $rule));
    }

    /** @return list<string> where an arch test is off, as whole paths */
    public function offPaths(Ratify $Ratify, string $rule): array
    {
        return array_map(fn (DisabledRule $Off): string => "$Ratify->root/$Off->path", $this->offRules($Ratify, $rule));
    }

    /**
     * What a test is to ignore, as Pest needs it. It matches by prefix, so a folder ends with `\`.
     *
     * @return list<string>
     */
    public function ignored(Ratify $Ratify, string $rule): array
    {
        $ignored = [];

        foreach ($this->disabledRules($Ratify) as $Off) {
            if ($Off->rule !== $rule) {
                continue;
            }

            // The arch tests look at nothing outside the folders of source.
            $name = $Ratify->Source->classOf($Off->path);
            $name === null || $ignored[] = $name.(is_dir("$Ratify->root/$Off->path") ? '\\' : '');
        }

        return $ignored;
    }
}
