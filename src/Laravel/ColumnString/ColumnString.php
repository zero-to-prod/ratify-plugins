<?php

namespace Zerotoprod\RatifyPlugins\Laravel\ColumnString;

use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanService;

/** A column is named by its case in the enum of its table, never by a string. */
final readonly class ColumnString implements Preset
{
    /**
     * @param  list<string>  $paths  the files of the enums, as globs from the root. Those with the attribute count, or every one without it
     * @param  class-string|null  $attribute  what names the table of an enum. Without it, the name of the enum does, as `Users` or `User` for users
     * @param  list<string>  $ignoredColumns  columns whose names are common words
     * @param  string|null  $tip  what to do instead
     *
     * @throws InvalidArgumentException when there are no paths, which would report nothing
     */
    public function __construct(private array $paths, private ?string $attribute = null, private array $ignoredColumns = [], private ?string $tip = null)
    {
        $paths !== [] || throw new InvalidArgumentException('There are no paths, so no string would name a column.');
    }

    public function define(): array
    {
        return [
            new PhpStanService(EnumDiscovery::class, ['paths' => $this->paths, 'attribute' => $this->attribute]),
            new PhpStanRule(ColumnStringRule::class, ['ignoredColumns' => $this->ignoredColumns], tip: $this->tip),
        ];
    }
}
