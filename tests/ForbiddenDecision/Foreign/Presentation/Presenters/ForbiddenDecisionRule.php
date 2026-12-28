<?php

namespace Acme\Shop\Presentation\Presenters;

final readonly class ForbiddenDecisionRule
{
    public function violation(int $size): string
    {
        return $size > 1 ? 'many' : 'one';
    }

    public function clean(?string $label): string
    {
        return is_null($label) ? '' : 'one';
    }
}
