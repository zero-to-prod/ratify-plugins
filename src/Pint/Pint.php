<?php

namespace Zerotoprod\RatifyPlugins\Pint;

use Zerotoprod\Ratify\Exclusion;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Tool;
use Zerotoprod\Ratify\WritesFiles;
use Zerotoprod\RatifyPlugins\Found;

/** Pint, which reads pint.json, as IDEs do. */
final readonly class Pint implements Tool, WritesFiles
{
    /** @param  list<string>  $exclude  paths from the root, besides what is planted */
    public function __construct(private string $preset, private array $exclude = []) {}

    public function key(): string
    {
        return 'pint';
    }

    public function settings(Ratify $Ratify): array
    {
        return ['preset' => $this->preset, 'exclude' => new Exclusion($this->exclude)];
    }

    public function reads(): array
    {
        return [PintRule::class];
    }

    public function files(Ratify $Ratify): array
    {
        // Pint takes a `*` in `exclude` as itself, so each folder is written out.
        $settings = ['preset' => $this->preset, 'exclude' => [...$this->exclude, ...Found::planted($Ratify)], 'rules' => (object) self::rules($Ratify)];

        return ['pint.json' => json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n"];
    }

    /** @return array<string, bool|array<string, mixed>> */
    private static function rules(Ratify $Ratify): array
    {
        $rules = [];

        foreach ($Ratify->read(PintRule::class) as $PintRule) {
            $rules[$PintRule->name] = $PintRule->value;
        }

        return $rules;
    }
}
