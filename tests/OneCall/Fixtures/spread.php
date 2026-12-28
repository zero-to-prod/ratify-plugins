<?php

namespace Fixtures\Spread;

final class AfterConstructor
{
    use Far;

    public function __construct()
    {
        // The call of the trait is as far into its file as this constructor is into this one, and is not in it. It takes some text to reach that far, which this is.
        // The call of the trait is as far into its file as this constructor is into this one, and is not in it. It takes some text to reach that far, which this is.
    }
}

final class InLoopOfTrait // report
{
    use Looped;
}

final class WithUnnamed // report
{
    public function run(): object
    {
        $Unnamed = new class
        {
            public function now(): int
            {
                return time();
            }
        };
        time();

        return $Unnamed;
    }
}
