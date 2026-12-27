<?php

namespace Acme\Fixture\Traits;

use Illuminate\Contracts\Support\Arrayable;

/** What a DataModel uses. */
trait DataModel
{
    use \Zerotoprod\DataModel\DataModel;

    /** @param  Arrayable<array-key, mixed>  $Arrayable */
    public static function of(Arrayable $Arrayable): self
    {
        return self::from($Arrayable->toArray());
    }

    /** @return array<array-key, mixed> */
    public function toArray(): array
    {
        return (array) $this;
    }
}
