<?php

namespace Zerotoprod\RatifyPlugins\DataModels;

use BackedEnum;
use Zerotoprod\Ratify\Expectations\IsFinal;
use Zerotoprod\Ratify\Expectations\IsKind;
use Zerotoprod\Ratify\Expectations\IsReadonly;
use Zerotoprod\Ratify\Expectations\MustExtend;
use Zerotoprod\Ratify\Expectations\UsesTraits;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\RatifyPlugins\PhpStan\ClassRole;

/** What a DataModel is: a final readonly class that extends nothing and uses the trait. The rules know one by the trait. */
final readonly class DataModels implements Preset
{
    /**
     * @param  class-string  $trait
     * @param  list<BackedEnum|string>  $in  the folders that hold nothing else
     */
    public function __construct(private string $trait, private array $in) {}

    public function define(): array
    {
        $because = 'A DataModel is a final readonly class that extends nothing and uses the trait.';

        return [
            new ClassRole('dataModel', [$this->trait]),
            // What a folder without files breaks is for coverage to say.
            new Rule('dataModels.kind', new In(...$this->in), [new IsKind(Kind::Class_)], $because, optional: true),
            new Rule(
                'dataModels',
                new AllOf(new In(...$this->in), new OfKind(Kind::Class_)),
                [new IsFinal, new IsReadonly, new MustExtend(null), new UsesTraits([$this->trait])],
                $because,
                optional: true,
            ),
        ];
    }
}
