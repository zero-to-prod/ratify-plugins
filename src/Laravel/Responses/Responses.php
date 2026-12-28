<?php

namespace Zerotoprod\RatifyPlugins\Laravel\Responses;

use BackedEnum;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\ResponseTrait;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response as ResponseFacade;
use PhpParser\Node\Expr;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\EveryArgument\BeFrom;
use Zerotoprod\RatifyPlugins\EveryArgument\BeOfType;
use Zerotoprod\RatifyPlugins\EveryArgument\BeWrittenAs;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;

/** What answers a request does so with a model, so that each body has a declared shape, and takes its headers from it. */
final readonly class Responses implements Preset
{
    /** Every form of an expression but a written array, which headers may not be. */
    private const array notWritten = [
        Expr\Variable::class, Expr\PropertyFetch::class, Expr\NullsafePropertyFetch::class, Expr\StaticPropertyFetch::class,
        Expr\ArrayDimFetch::class, Expr\CallLike::class, Expr\ConstFetch::class, Expr\ClassConstFetch::class,
        Expr\Ternary::class, Expr\Match_::class, Expr\BinaryOp::class, Expr\Assign::class, Expr\Cast::class,
    ];

    /** The position of the headers in each function and method that builds a response, and in `new`. */
    private const array headers = ['response' => 2, 'redirect' => 2, 'back' => 1, 'to_route' => 3, 'to_action' => 3];

    private const array factory = [
        'make' => 2, 'json' => 2, 'jsonp' => 3, 'noContent' => 1, 'view' => 3, 'file' => 1, 'download' => 2,
        'stream' => 2, 'streamJson' => 2, 'streamDownload' => 2, 'eventStream' => 1,
        'redirectTo' => 2, 'redirectToRoute' => 3, 'redirectToAction' => 3, 'redirectGuest' => 2, 'redirectToIntended' => 2,
    ];

    private const array redirector = [
        'to' => 2, 'away' => 2, 'secure' => 2, 'guest' => 2, 'intended' => 2, 'back' => 1, 'refresh' => 1,
        'route' => 3, 'action' => 3, 'signedRoute' => 4, 'temporarySignedRoute' => 4,
    ];

    private const string body = 'The body of this response has no declared shape. Respond with a model.';

    /**
     * @param  list<BackedEnum|string>  $in  what answers requests, as namespaces or classes, and as paths for the files whose closures do. A body of JSON is checked everywhere
     * @param  list<BackedEnum|string>  $models  where the model of a body may be from. Without any, no body is checked
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  bool  $headers  whether headers that are written out are reported
     */
    public function __construct(private array $in, private array $models, private array $mayMatchNothing = [], private bool $headers = true) {}

    public function define(): array
    {
        return [...$this->models === [] ? [] : $this->bodies(), ...$this->headers ? $this->headers() : []];
    }

    /** @return list<EveryArgument> */
    private function bodies(): array
    {
        $must = [new BeFrom($this->models), new BeOfType(['scalar', 'null'])];

        return [
            new EveryArgument(
                ['response' => 0],
                must: $must,
                instead: self::body,
                name: 'responseBody',
                in: $this->in,
                mayMatchNothing: $this->mayMatchNothing,
                parameters: ['content'],
                identifier: 'respondWithModel',
            ),
            // A body of JSON is one wherever it is built. Without one it sends an empty array.
            new EveryArgument(
                [ResponseFactory::class => ['json' => 0], ResponseFacade::class => ['json' => 0], JsonResponse::class => ['__construct' => 0]],
                must: $must,
                instead: self::body,
                name: 'jsonBody',
                mayMatchNothing: $this->mayMatchNothing,
                parameters: ['data'],
                required: true,
                identifier: 'respondWithModel',
            ),
        ];
    }

    /** @return list<EveryArgument|ForbiddenCall> */
    private function headers(): array
    {
        $instead = 'The headers of this response are written out here. Take them from the model.';

        return [
            new EveryArgument(
                [
                    ...self::headers,
                    ResponseFactory::class => self::factory,
                    ResponseFacade::class => self::factory,
                    Redirector::class => self::redirector,
                    Redirect::class => self::redirector,
                    // Those of Laravel, and of JSON, a file, a stream and a redirect, extend it, and take their headers there too.
                    Response::class => ['__construct' => 2],
                ],
                must: new BeWrittenAs(self::notWritten),
                instead: $instead,
                name: 'responseHeaders',
                in: $this->in,
                mayMatchNothing: $this->mayMatchNothing,
                parameters: ['headers'],
                identifier: 'respondWithModel',
            ),
            new ForbiddenCall(
                [ResponseTrait::class => ['header', 'withHeaders']],
                instead: $instead,
                name: 'addedHeaders',
                in: $this->in,
                mayMatchNothing: $this->mayMatchNothing,
                identifier: 'respondWithModel',
            ),
        ];
    }
}
