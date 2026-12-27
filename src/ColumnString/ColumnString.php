<?php

namespace Zerotoprod\RatifyPlugins\ColumnString;

use InvalidArgumentException;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanService;

/** A column is named by its case in the enum of its table, never by a string. */
final readonly class ColumnString implements Plugin
{
    /** How the enum of a table is known: by its name, as `Users` or `User` for users, or by what its attribute says. */
    private const array tableNames = ['studly', 'singularStudly', 'attribute'];

    /**
     * @param  list<string>  $paths  the files of the enums, as globs from the root. Those with the attribute count, or every one without it
     * @param  class-string|null  $attribute  what names the table of an enum
     * @param  string  $tableName  one of the table names
     * @param  list<string>  $ignoredColumns  columns whose names are common words
     * @param  string|null  $tip  what to do instead
     *
     * @throws InvalidArgumentException when there are no paths, or the table name is not one of those, which would report less without an error
     */
    public function __construct(private array $paths, private ?string $attribute = null, private string $tableName = 'studly', private array $ignoredColumns = [], private ?string $tip = null)
    {
        $paths !== [] || throw new InvalidArgumentException('There are no paths, so no string would name a column.');
        in_array($tableName, self::tableNames, true) || throw new InvalidArgumentException("tableName is $tableName, which is none of ".implode(', ', self::tableNames).'.');
    }

    public function plugins(): array
    {
        return [
            new PhpStanService(EnumDiscovery::class, ['paths' => $this->paths, 'attribute' => $this->attribute]),
            new PhpStanRule(ColumnStringRule::class, ['tableName' => $this->tableName, 'ignoredColumns' => $this->ignoredColumns], tip: $this->tip),
        ];
    }
}
