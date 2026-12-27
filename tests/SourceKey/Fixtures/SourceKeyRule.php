<?php

namespace Fixtures\SourceKeyRule;

use Acme\Fixture\Integrations\Mail\DataModels\MessageModel;
use Acme\Fixture\Sources\Mail\Attachment;
use Acme\Fixture\Sources\Mail\Message;
use Acme\Fixture\Sources\Pgsql\Orders;
use Acme\Fixture\Storage\DB\Pgsql\Models\OrderModel;

function build(array $body, string $key): void
{
    MessageModel::from([Message::subject->value => 'a']);
    MessageModel::from(['subject' => 'a']);
    MessageModel::from($body);
    MessageModel::from(...);
    MessageModel::{$key}(['subjcet' => 'a']);
    OrderModel::from([Orders::id->value => 'a', Orders::note->value => null]);
    MessageModel::from(['subjcet' => 'a']); // report
    MessageModel::from([Attachment::size->value => 'a']); // report
    MessageModel::from([$key => 'a']); // report
    MessageModel::from(['a']); // report
    MessageModel::from([...$body]); // report
    OrderModel::from([
        Orders::id->value => 'a',
        'notes' => null, // report
    ]);
}
