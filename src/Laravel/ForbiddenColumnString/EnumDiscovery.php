<?php

namespace Zerotoprod\RatifyPlugins\Laravel\ForbiddenColumnString;

use InvalidArgumentException;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * Finds the enums in some files, which have the attribute when one is given. The names of the classes are read from the files.
 *
 * @internal
 */
final class EnumDiscovery
{
    /** @var list<ClassReflection> */
    private readonly array $enums;

    /**
     * @param  list<string>  $paths  globs from the root, where `*` is one folder or file
     * @param  class-string|null  $attribute  what names the table of an enum
     *
     * @throws InvalidArgumentException when a path holds nothing, as after a folder is renamed, or there is no such attribute, or no enum is found, as no string would name a column without an error
     */
    public function __construct(
        private readonly ReflectionProvider $ReflectionProvider,
        private readonly Places $Places,
        private readonly array $paths,
        public readonly ?string $attribute = null,
    ) {
        $attribute === null || $ReflectionProvider->hasClass($attribute) || throw new InvalidArgumentException("The attribute is $attribute, which does not exist.");

        foreach ($paths as $path) {
            if ((glob("$Places->root/$path") ?: []) === []) {
                throw new InvalidArgumentException("There are no files in $path.");
            }
        }

        $files = array_merge([], ...array_map(fn (string $path): array => glob("$Places->root/$path") ?: [], $paths));
        $this->enums = array_values(array_filter(array_map($this->enumIn(...), $files)));
        $this->enums !== [] || throw new InvalidArgumentException('There is no enum'.($attribute === null ? '' : " with #[$attribute]").' in '.implode(' or ', $paths).', so no string would name a column.');
    }

    /** @return list<ClassReflection> */
    public function enums(): array
    {
        return $this->enums;
    }

    /** @return list<string> the folders that hold them, up to the first `*` */
    public function folders(): array
    {
        return array_values(array_unique(array_map(
            fn (string $path): string => "{$this->Places->root}/".dirname((string) preg_replace('/[*?\[{].*/s', '*', $path)),
            $this->paths,
        )));
    }

    private function enumIn(string $file): ?ClassReflection
    {
        $code = (string) file_get_contents($file);

        if (preg_match('/^\s*enum\s+(\w+)/m', $code, $enum) !== 1) {
            return null;
        }

        $namespace = preg_match('/^\s*namespace\s+([\w\\\\]+)\s*[;{]/m', $code, $match) === 1 ? "$match[1]\\" : '';

        if (! $this->ReflectionProvider->hasClass($namespace.$enum[1])) {
            return null;
        }

        $ClassReflection = $this->ReflectionProvider->getClass($namespace.$enum[1]);

        return $this->attribute === null || $ClassReflection->getNativeReflection()->getAttributes($this->attribute) !== [] ? $ClassReflection : null;
    }
}
