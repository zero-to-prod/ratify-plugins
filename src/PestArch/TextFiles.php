<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;
use WeakMap;
use Zerotoprod\Ratify\Ratify;

/**
 * The files that the tests of one definition look for text in, each listed and read once.
 *
 * @internal
 */
final class TextFiles
{
    /** How many bytes are kept. A file beyond that is read each time. */
    private const int limit = 16_777_216;

    /** @var array<string, list<SplFileInfo>> */
    private array $files = [];

    /** @var array<string, string> */
    private array $contents = [];

    private int $size = 0;

    public static function of(Ratify $Ratify): self
    {
        /** @var WeakMap<Ratify, self> $all */
        static $all = new WeakMap;

        return $all[$Ratify] ??= new self;
    }

    /** @return list<SplFileInfo> */
    public function in(string $folder, string $names): array
    {
        return $this->files["$folder\0$names"] ??= array_values(iterator_to_array(Finder::create()->files()->name($names)->in($folder)));
    }

    public function contents(SplFileInfo $File): string
    {
        $path = $File->getPathname();

        if (isset($this->contents[$path])) {
            return $this->contents[$path];
        }

        $contents = $File->getContents();
        $this->size += strlen($contents);

        if ($this->size <= self::limit) {
            $this->contents[$path] = $contents;
        }

        return $contents;
    }
}
