<?php

namespace Acme\Shop\Domain\UseCases;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class RequiredCase {}

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ExemptEnum {}

enum Marked: string
{
    #[RequiredCase]
    case marked = 'marked';

    case unmarked = 'unmarked';
}

#[ExemptEnum]
enum Skipped: string
{
    case skipped = 'skipped';
}
