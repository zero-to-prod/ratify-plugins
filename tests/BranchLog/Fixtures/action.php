<?php

namespace Acme\Fixture\Fixtures\BranchLog;

final readonly class Audit
{
    public function LogFailureAction(): void {}
}

function action(bool $a, Audit $audit): void
{
    if ($a) {
        $audit->LogFailureAction();
    }

    if ($a) { // report
    }
}
