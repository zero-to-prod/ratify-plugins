<?php

use Acme\Shop\State\NoteKey;
use Acme\Shop\Support\Typed;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Log;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\CallArgument\BeFrom;
use Zerotoprod\RatifyPlugins\CallArgument\CallArgument;
use Zerotoprod\RatifyPlugins\CallArgument\NotBeText;

// Those of paths are brought by Routes.
return [
    new CallArgument('logChannel', calls: array_fill_keys([Log::class, LogManager::class], ['channel' => 0, 'stack' => null]), must: new NotBeText([NoteKey::class => null]), message: 'Name the channel with a case of NoteKey.'),
    new CallArgument('logContext', calls: array_fill_keys([Log::class, LogManager::class], ['info' => 1]), must: new BeFrom([ForeignLayer::responses]), message: 'Log what an output holds.', parameters: ['context']),
    new CallArgument(
        'pageProps',
        calls: ['inertia' => 1, 'Inertia\Inertia' => ['render' => 1], 'Inertia\ResponseFactory' => ['render' => 1]],
        must: new BeFrom([ForeignLayer::props], attribute: Typed::class, through: ['all']),
        message: 'Pass a props model.',
        parameters: ['props'],
        identifier: 'respondWithModel',
    ),
];
