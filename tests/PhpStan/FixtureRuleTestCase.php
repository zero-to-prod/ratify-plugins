<?php

namespace Tests\PhpStan;

use PhpParser\Node;
use PHPStan\Rules\Rule;
use Tests\Project\Recipes;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\Rector\Rector;

/** Runs the recipes of tests/Project, over a fixture that is written for that project. */
class FixtureRuleTestCase extends BoundaryRuleTestCase
{
    /** @var list<string> the recipes that the test is of. All of them without any */
    private static array $recipes = [];

    /** @var list<Contribution|Preset> what the test gives in place of a recipe */
    private static array $defined = [];

    /** The folder of that project. */
    public static function root(): string
    {
        return dirname(__DIR__).'/Project';
    }

    protected static function definition(): Ratify
    {
        return new Ratify(
            self::root(),
            [
                new PestArch, new PhpStan(paths: ['app', 'routes'], level: 0), new Rector(paths: ['app']),
                ...self::$defined ?: (self::$recipes === [] ? Recipes::all() : Recipes::of(...self::$recipes)),
            ],
            ['Acme\Fixture' => 'app'],
        );
    }

    protected static function cacheKey(): string
    {
        return implode(' ', self::$recipes).serialize(self::$defined);
    }

    /**
     * The lines that the rules of the recipes report of a fixture are those that are marked.
     *
     * @param  string|list<string>  $recipes
     */
    public function assertRecipeReports(string|array $recipes, string $path): void
    {
        $this->assertReportsMarkedLines($this->useRecipes($recipes), $path);
    }

    /**
     * @param  string|list<string>  $recipes
     * @return AllRules the rules that they bring
     */
    public function useRecipes(string|array $recipes): AllRules
    {
        self::$recipes = (array) $recipes;
        self::$defined = [];

        return $this->useDefined();
    }

    /** @param  list<Contribution|Preset>  $define */
    public static function define(array $define): void
    {
        self::$recipes = [];
        self::$defined = $define;
    }

    /** @return AllRules the rules of what is defined, which are then in use */
    public function useDefined(): AllRules
    {
        $classes = array_unique(array_map(fn (PhpStanRule $PhpStanRule): string => $PhpStanRule->class, self::definition()->all(PhpStanRule::class)));
        $rules = array_merge(...array_map(fn (string $class): array => self::getContainer()->getServicesByTag($class), array_values($classes)));
        /** @var list<Rule<Node>> $rules */
        $AllRules = new AllRules($rules);
        $this->useRule($AllRules);

        return $AllRules;
    }
}
