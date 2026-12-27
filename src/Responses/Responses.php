<?php

namespace Zerotoprod\RatifyPlugins\Responses;

use BackedEnum;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Support\Facades\Response as ResponseFacade;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\JsonResponse as SymfonyJsonResponse;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\TypedArgument\TypedArgument;

/** What answers a request does so with a model: the body of a response, and the props of an Inertia page. */
final readonly class Responses implements Plugin
{
    /** What is not done: return an array, give a body without a declared shape, and write out headers. */
    private const array checks = ['arrayReturn', 'untypedBody', 'looseHeaders'];

    /**
     * @param  list<BackedEnum|string>  $in  what answers requests, as folders, namespaces or classes, and as paths for the files whose closures do
     * @param  list<BackedEnum|string>  $models  where the model of a body may be from. Without any, a body of JSON is not checked
     * @param  list<BackedEnum|string>  $props  where the props of a page may be from
     * @param  class-string|null  $attribute  what the props have to be marked with
     * @param  list<string>  $checks  some of the checks of a body
     * @param  list<string>  $unwrap  the methods that turn props into an array, for a project where it is not this one
     * @param  string|null  $bodyTip  what to do instead, for a body
     * @param  string|null  $pageTip  what to do instead, for a page
     *
     * @throws InvalidArgumentException when it is told to look for what it does not know, which would report less without an error
     */
    public function __construct(
        private array $in,
        private array $models,
        private array $props,
        private ?string $attribute = null,
        private array $checks = self::checks,
        private array $unwrap = ['toArray'],
        private ?string $bodyTip = null,
        private ?string $pageTip = null,
    ) {
        $props !== [] || throw new InvalidArgumentException('There is nowhere for the props of a page to be from, so no page would be checked.');
        $checks !== [] || throw new InvalidArgumentException('There are no checks. Give some of '.implode(', ', self::checks).', or leave them out for all.');
        $unknown = array_diff($checks, self::checks);
        $unknown === [] || throw new InvalidArgumentException(implode(', ', $unknown).' is among the checks, which are '.implode(', ', self::checks).'.');
    }

    public function plugins(): array
    {
        return [
            new PhpStanRule(ResponseBodyRule::class, [
                'checks' => $this->checks,
            ], in: $this->in, identifier: 'respondWithModel', tip: $this->bodyTip),
            ...$this->models !== [] && in_array('untypedBody', $this->checks, true) ? [$this->jsonBody()] : [],
            new TypedArgument(
                'pageProps',
                message: trim("The props of this page have no declared shape. $this->pageTip"),
                from: $this->props,
                calls: ['inertia' => 1, 'Inertia\Inertia' => ['render' => 1], 'Inertia\ResponseFactory' => ['render' => 1]],
                parameters: ['props'],
                attribute: $this->attribute,
                unwrap: $this->unwrap,
                identifier: 'respondWithModel',
            ),
        ];
    }

    private function jsonBody(): TypedArgument
    {
        return new TypedArgument(
            'jsonBody',
            message: trim("The body of this response has no declared shape. $this->bodyTip"),
            from: $this->models,
            calls: [ResponseFactory::class => ['json' => 0], ResponseFacade::class => ['json' => 0], SymfonyJsonResponse::class => ['__construct' => 0]],
            parameters: ['data'],
            identifier: 'respondWithModel',
        );
    }
}
