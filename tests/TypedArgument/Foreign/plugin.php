<?php

use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Log;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\TypedArgument\TypedArgument;

// Those of a page and a body are brought by Responses.
return new TypedArgument('logContext', message: 'Log what an output holds.', from: [ForeignLayer::responses], calls: array_fill_keys([Log::class, LogManager::class], ['info' => 1]), parameters: ['context']);
