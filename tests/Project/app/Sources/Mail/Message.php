<?php

namespace Acme\Fixture\Sources\Mail;

/** The fields of a message. It is no table, so none of them is a column. */
enum Message: string
{
    case subject = 'subject';
}
