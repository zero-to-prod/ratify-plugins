<?php

namespace Acme\Fixture\Traits;

/** What a request model uses beside DataModel. */
trait IsRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }
}
