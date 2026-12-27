<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\State\Notebook;
use Acme\Shop\State\NoteKey;
use Acme\Shop\State\Notes\Queries\HasNote;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Session;

final readonly class StoreAccessRule
{
    public function violation(Notebook $Notebook): void
    {
        Context::add(NoteKey::traceId->value, 1);
        context();
        $Notebook->open();
        $Notebook->writeLine('a');
        cache();
        Session::flush();
    }

    public function clean(Notebook $Notebook, HasNote $HasNote): bool
    {
        $Notebook->writeNothing();

        return $HasNote->run();
    }
}
