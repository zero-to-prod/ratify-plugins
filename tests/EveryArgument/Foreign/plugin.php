<?php

use Acme\Shop\State\NoteKey;
use Acme\Shop\Support\Typed;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Log;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\EveryArgument\BeFrom;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\EveryArgument\NotBeText;

// Those of paths are brought by Routes.
return [
    new EveryArgument(array_fill_keys([Log::class, LogManager::class], ['channel' => 0, 'stack' => null]), must: new NotBeText([NoteKey::class => null]), instead: 'Name the channel with a case of NoteKey.', name: 'logChannel'),
    new EveryArgument(array_fill_keys([Log::class, LogManager::class], ['info' => 1]), must: new BeFrom([ForeignLayer::responses]), instead: 'Log what an output holds.', name: 'logContext', parameters: ['context']),
    new EveryArgument(
        ['inertia' => 1, 'Inertia\Inertia' => ['render' => 1], 'Inertia\ResponseFactory' => ['render' => 1]],
        must: new BeFrom([ForeignLayer::props], attribute: Typed::class, through: ['all']),
        instead: 'Pass a props model.',
        name: 'pageProps',
        parameters: ['props'],
        identifier: 'respondWithModel',
    ),
];
