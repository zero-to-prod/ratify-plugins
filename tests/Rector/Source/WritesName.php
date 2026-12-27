<?php

namespace Tests\Rector\Source;

trait WritesName
{
    public function rename(string $name): void
    {
        $this->name = $name;
    }
}
