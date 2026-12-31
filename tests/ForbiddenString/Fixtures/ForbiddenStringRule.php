<?php

namespace Acme\Fixture\Fixtures\ForbiddenString;

function strings(): array
{
    return [
        'pending_order', // report
        '/checkout', // report
        'errors',
        'not_forbidden',
    ];
}
