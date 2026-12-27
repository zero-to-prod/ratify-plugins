<?php

namespace Acme\Fixture\Routes;

enum Web: string
{
    case home = '/';
    case checkout = '/checkout';
    case orderPattern = '/orders/{id}';

    public function uri(): string
    {
        return $this->value;
    }

    /** The path as `$Request->is()` takes it. */
    public function pattern(): string
    {
        return ltrim((string) preg_replace('/\{\w+}/', '*', $this->uri()), '/') ?: '/';
    }
}
