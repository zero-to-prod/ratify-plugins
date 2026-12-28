<?php

namespace Acme\Shop\Presentation\Endpoints;

final readonly class ForbiddenDecisionRule
{
    // Clean, as this project lets its endpoints decide.
    public function clean(int $size): void
    {
        if ($size > 1) {
            return;
        }
    }
}
