<?php

namespace Acme\Fixture\Routes;

enum Api: string
{
    public const string prefix = 'api';

    case customers = '/customers';
    case orders = '/orders';
    case orderPattern = '/orders/{order}';

    /** What `$Request->is()` takes for every path below this one. */
    public static function anyPattern(string $path = ''): string
    {
        return self::prefix."$path/*";
    }

    public function uri(): string
    {
        return '/'.self::prefix.$this->value;
    }

    public function pattern(): string
    {
        return ltrim((string) preg_replace('/\{\w+}/', '*', $this->uri()), '/');
    }
}
