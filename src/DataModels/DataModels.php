<?php

namespace Zerotoprod\RatifyPlugins\DataModels;

use BackedEnum;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectations\BeFinal;
use Zerotoprod\Ratify\Expectations\BeOfKind;
use Zerotoprod\Ratify\Expectations\BeReadonly;
use Zerotoprod\Ratify\Expectations\ExtendNothing;
use Zerotoprod\Ratify\Expectations\UseTraits;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Preset;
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
            new EveryClass(new In(...$this->in), must: [new BeOfKind(Kind::Class_)], because: $because, name: 'dataModels.kind', mayMatchNothing: true),
            new EveryClass(
                new AllOf(new In(...$this->in), new OfKind(Kind::Class_)),
                must: [new BeFinal, new BeReadonly, new ExtendNothing, new UseTraits([$this->trait])],
                because: $because,
                name: 'dataModels',
                mayMatchNothing: true,
            ),
        ];
    }
}
