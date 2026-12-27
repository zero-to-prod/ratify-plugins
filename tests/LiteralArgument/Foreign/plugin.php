<?php

use Acme\Shop\State\NoteKey;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Log;
use Zerotoprod\RatifyPlugins\LiteralArgument\LiteralArgument;

// Those of paths are brought by Routes.
return new LiteralArgument('logChannel', message: 'Name the channel with', enums: [NoteKey::class => null], calls: array_fill_keys([Log::class, LogManager::class], ['channel' => 0, 'stack' => null]));
