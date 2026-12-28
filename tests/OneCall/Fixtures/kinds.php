<?php

namespace Fixtures\Kinds;

interface Contract
{
    public function run(): void;
}

enum Choice
{
    case One;
}

abstract class Base
{
    public function run(): int
    {
        return time();
    }
}

final class Holder
{
    public function run(): object
    {
        return new class
        {
            public function now(): int
            {
                return time();
            }
        };
    }
}

trait Timed
{
    public function now(): int
    {
        return time();
    }
}

final class Once
{
    use Timed;
}

final class Twice // report
{
    public function run(): int
    {
        return time() + time();
    }
}
