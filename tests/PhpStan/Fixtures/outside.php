<?php

namespace Acme\Fixture\Values {
    function now(): int
    {
        return time(); // report
    }
}

namespace {
    function later(): int
    {
        return time();
    }
}
