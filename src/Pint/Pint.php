<?php

namespace Zerotoprod\RatifyPlugins\Pint;

use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Tool;
use Zerotoprod\Ratify\WritesFiles;
use Zerotoprod\RatifyPlugins\Leaf;

/** Pint, which reads pint.json, as IDEs do. */
final readonly class Pint implements Tool, WritesFiles
{
    use Leaf;

    /** @param  list<string>  $exclude  paths from the root, besides what is planted */
    public function __construct(private string $preset, private array $exclude = []) {}

    public function key(): string
    {
        return 'pint';
    }

    public function settings(Architecture $Architecture): array
    {
        return ['preset' => $this->preset, 'exclude' => $this->exclude, 'rules' => self::rules($Architecture)];
    }

    public function reads(): array
    {
        return [PintRule::class];
    }

    public function exclusions(): array
    {
        return ['exclude'];
    }

    public function files(Architecture $Architecture): array
    {
        // Pint takes a `*` in `exclude` as itself, so each folder is written out.
        $planted = array_map(
            fn (string $path): string => substr($path, strlen("$Architecture->root/")),
            array_merge([], ...array_map($Architecture->paths(...), $Architecture->planted)),
        );
        $settings = ['preset' => $this->preset, 'exclude' => [...$this->exclude, ...$planted], 'rules' => (object) self::rules($Architecture)];

        return ['pint.json' => json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n"];
    }

    /** @return array<string, bool|array<string, mixed>> */
    private static function rules(Architecture $Architecture): array
    {
        $rules = [];

        foreach ($Architecture->PluginSet->read(PintRule::class) as $PintRule) {
            $rules[$PintRule->name] = $PintRule->value;
        }

        return $rules;
    }
}
