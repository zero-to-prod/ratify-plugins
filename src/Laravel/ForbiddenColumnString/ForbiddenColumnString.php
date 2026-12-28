<?php

namespace Zerotoprod\RatifyPlugins\Laravel\ForbiddenColumnString;

use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** A column is named by its case in the enum of its table, never by a string. */
final readonly class ForbiddenColumnString implements Preset
{
    /**
     * @param  list<string>  $paths  the files of the enums, as globs from the root. Those with the attribute count, or every one without it
     * @param  string|null  $instead  what to do instead
     * @param  string|null  $name  what an exemption calls it, as `ForbiddenColumnStringRule:name`, and its identifier
     * @param  class-string|null  $attribute  what names the table of an enum. Without it, the name of the enum does, as `Users` or `User` for users
     * @param  list<string>  $ignoredColumns  columns whose names are common words
     *
     * @throws InvalidArgumentException when there are no paths, which would report nothing
     */
    public function __construct(
        private array $paths,
        private ?string $instead = null,
        private ?string $name = null,
        private ?string $attribute = null,
        private array $ignoredColumns = [],
    ) {
        $paths !== [] || throw new InvalidArgumentException('There are no paths, so no string would name a column.');
    }

    public function define(): array
    {
        return [new PhpStanRule(
            ForbiddenColumnStringRule::class,
            [
                'paths' => $this->paths,
                'attribute' => $this->attribute,
                'ignoredColumns' => $this->ignoredColumns,
            ],
            name: $this->name,
            tip: $this->instead,
        )];
    }
}
