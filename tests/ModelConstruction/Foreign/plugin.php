<?php

use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstruction;
use Tests\PhpStan\Foreign\ForeignLayer;

return [
    new ModelConstruction(
        'input',
        layer: ForeignLayer::requests,
        builders: ['from'],
        argument: 'never',
        except: [ForeignLayer::requests],
        message: 'Input is filled in by the framework.',
    ),
    new ModelConstruction(
        'headerInput',
        layer: ForeignLayer::headers,
        builders: ['from'],
        argument: 'requestHeaders',
        variable: 'camelCase',
        message: 'Write $locale = Locale::from($request->header());',
    ),
    new ModelConstruction('output', layer: ForeignLayer::responses, builders: ['from'], argument: 'any', message: 'Use from().'),
];
