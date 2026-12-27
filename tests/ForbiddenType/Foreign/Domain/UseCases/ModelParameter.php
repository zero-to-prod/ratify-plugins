<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\Persistence\Tables\Invoice;

final readonly class ModelParameterRule
{
    public function violation(Invoice $Invoice): void {}

    public function clean(int $id): void {}
}
