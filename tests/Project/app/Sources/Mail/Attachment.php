<?php

namespace Acme\Fixture\Sources\Mail;

/** The fields of what a message comes with, which are not those of the message. */
enum Attachment: string
{
    case size = 'size';
}
