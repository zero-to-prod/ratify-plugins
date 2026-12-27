<?php

namespace Tests\PhpStan;

use Tests\PhpStan\Fixtures\PlantedNames;
use Tests\PhpStan\Fixtures\PlantedRule;
use Tests\Project;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Exemption;
use Zerotoprod\RatifyPlugins\PhpStan\LayerRole;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanService;

/** Builds PHPStan with a rule that only the tests of the tool have. */
class PlantedRuleTestCase extends BoundaryRuleTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        $Architecture = new Architecture(
            dirname(__DIR__, 2),
            Layer::class,
            'Acme\Fixture',
            'tests/Project/app',
            exemptions: [new Exemption([PlantedRule::class.':trim'], ['tests/PhpStan/Fixtures/Off'], 'A test.')],
            plugins: [
                new PhpStan(level: 0, paths: ['tests/PhpStan/Fixtures']),
                new LayerRole('calls', [Layer::callsRead, Layer::callsWrite]),
                // Neon gives `@` and `%` a meaning of their own.
                ...array_map(fn (string $name): PhpStanRule => new PhpStanRule(
                    PlantedRule::class,
                    ['message' => '@100% <Name>::class', 'layers' => [Layer::rules, Layer::values], 'name' => $name],
                    entry: $name,
                    identifier: 'planted',
                    tip: 'Do not.',
                ), ['strlen', 'trim']),
                new PhpStanService(PlantedNames::class, ['names' => ['strlen', 'trim']]),
            ],
        );

        return [Project::root().'/vendor/larastan/larastan/extension.neon', $Architecture->plugin(PhpStan::class)->file($Architecture)];
    }
}
