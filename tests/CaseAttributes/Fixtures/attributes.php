<?php

namespace Acme\Fixture\Fixtures\CaseAttributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Derived {}

#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class Composed {}

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ConfigKeys {}

enum Partly: string
{
    #[Derived]
    case derived = 'derived';

    #[Composed]
    case composed = 'composed';

    case unmarked = 'unmarked'; // report

    public const constantKey = 'constantKey';
}

#[ConfigKeys]
enum Skipped: string
{
    case skipped = 'skipped';
}

enum UnmarkedEnum: string
{
    // A class attribute that is not in unless does not exempt cases.
    case other = 'other'; // report
}
