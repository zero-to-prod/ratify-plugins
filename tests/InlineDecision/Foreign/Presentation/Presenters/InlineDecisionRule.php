<?php

namespace Acme\Shop\Presentation\Presenters;

final readonly class InlineDecisionRule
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
