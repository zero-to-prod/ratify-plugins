<?php

namespace Fixtures\SourceKeyProperty;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

final class PersonModel
{
    use DataModel;

    public string $name;

    #[Describe(['from' => 'years'])]
    public int $age;

    #[Describe(['default' => ''])]
    public string $town;
}

function build(array $body, string $key): void
{
    PersonModel::from(['name' => 'a', 'years' => 1, 'town' => 'b']);
    PersonModel::from([$key => 'a']);
    PersonModel::from([...$body]);
    PersonModel::from(['age' => 1]); // report
    PersonModel::from(['nmae' => 'a']); // report
    PersonModel::from(['a']); // report
}
