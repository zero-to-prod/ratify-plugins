<?php

namespace Acme\Fixture\Fixtures\ConstKeys;

final class Keys
{
    public const string type = 'type'; // report

    public const string name = 'other';

    public const int count = 1;

    public const string same = 'same', other = 'other'; // report

    public function method(): string
    {
        return self::type;
    }
}
