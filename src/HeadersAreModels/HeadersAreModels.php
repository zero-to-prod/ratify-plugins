<?php

namespace Zerotoprod\RatifyPlugins\HeadersAreModels;

use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Request as RequestFacade;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstruction;

/** Headers are read by a model, which is built from all of them. */
final readonly class HeadersAreModels implements Plugin
{
    /** @param  BackedEnum|string  $headers  the folder or namespace of the header models */
    public function __construct(private BackedEnum|string $headers) {}

    public function plugins(): array
    {
        $message = 'Build a header DataModel from $Request->header().';

        return [
            new ForbiddenCall('headerInput', calls: array_fill_keys([Request::class, RequestFacade::class], ['hasHeader', 'bearerToken']), message: $message),
            new ForbiddenCall('namedHeaderInput', calls: array_fill_keys([Request::class, RequestFacade::class], ['header']), message: $message, minArguments: 1, identifier: 'headerInput'),
            new ModelConstruction(
                'headerModel',
                layer: $this->headers,
                builders: ['from'],
                argument: 'requestHeaders',
                message: 'Write $<Name>Header = <Name>Header::from($Request->header());',
                variable: 'className',
            ),
        ];
    }
}
