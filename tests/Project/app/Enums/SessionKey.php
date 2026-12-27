<?php

namespace Acme\Fixture\Enums;

enum SessionKey: string
{
    case pendingOrder = 'pending_order';
    case errors = 'errors';
}
