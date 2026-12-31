<?php

namespace Acme\Fixture\Fixtures\ForbiddenStringKeys;

function strings(): array
{
    return [
        'pending_order' => 'pending_order', // report
        'not_forbidden' => 'not_forbidden',
    ];
}
