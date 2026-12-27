<?php

namespace Acme\Fixture\Integrations\Mail\DataModels;

use Acme\Fixture\Attributes\Source;
use Acme\Fixture\Sources\Mail\Message;
use Acme\Fixture\Traits\DataModel;

final readonly class MessageModel
{
    use DataModel;

    #[Source(Message::subject)]
    public string $subject;
}
