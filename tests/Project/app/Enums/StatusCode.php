<?php

namespace Acme\Fixture\Enums;

enum StatusCode: int
{
    case ok = 200;
    case notFound = 404;
}
