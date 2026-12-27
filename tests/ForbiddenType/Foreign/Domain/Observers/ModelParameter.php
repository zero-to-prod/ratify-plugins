<?php

namespace Acme\Shop\Domain\Observers;

use Acme\Shop\Persistence\Tables\Invoice;

final readonly class ModelParameterRule
{
    public function clean(Invoice $Invoice): void {}
}
