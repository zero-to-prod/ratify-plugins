<?php

namespace Zerotoprod\RatifyPlugins\RequestsAreInjected;

use BackedEnum;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Facades\Validator;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectations\HaveParameterAttributes;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstruction;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** A request model is taken as a controller parameter. It is neither built, read nor validated by hand, and is no FormRequest. */
final readonly class RequestsAreInjected implements Preset
{
    /** The methods that read or validate what a request holds. */
    private const array input = [
        'string', 'str', 'input', 'query', 'post', 'boolean', 'integer', 'float', 'date', 'enum',
        'filled', 'has', 'file', 'only', 'validate', 'validateWithBag', 'all', 'get', 'json', 'except', 'collect',
    ];

    /**
     * @param  BackedEnum|string  $requests  the folder or namespace of the request models
     * @param  BackedEnum|string  $controllers  the folder or namespace of the classes whose public methods take one
     * @param  class-string  $attribute  what has one injected, and alone may build and validate it
     * @param  list<string>  $builders  the static methods that build one
     * @param  BackedEnum|string  $layer  the layer, folder or namespace that has no FormRequest
     */
    public function __construct(private BackedEnum|string $requests, private BackedEnum|string $controllers, private string $attribute, private array $builders = ['from', 'of'], private BackedEnum|string $layer = 'app') {}

    public function define(): array
    {
        $requests = $this->requests instanceof BackedEnum ? (string) $this->requests->value : $this->requests;
        $controllers = $this->controllers instanceof BackedEnum ? (string) $this->controllers->value : $this->controllers;
        $attribute = '#['.Syntax::basename($this->attribute).']';
        $message = "Take $attribute <Name>Request \$<Name>Request as a controller parameter.";

        return [
            new ModelConstruction(
                'requestModel',
                layer: $this->requests,
                builders: $this->builders,
                argument: 'never',
                message: $message,
                except: [$this->attribute],
            ),
            new ForbiddenCall(
                'requestModel',
                calls: ['validator', Validator::class => ['*'], Factory::class => ['*']],
                message: $message,
                minArguments: 1,
                except: [$this->attribute],
            ),
            new ForbiddenCall(
                'requestInput',
                calls: [Request::class => self::input, RequestFacade::class => self::input],
                message: "Take a request DataModel with $attribute.",
                except: [$this->attribute],
            ),
            new EveryClass(
                new AllOf(new In($controllers), new OfKind(Kind::Class_)),
                must: [new HaveParameterAttributes([$requests => $this->attribute])],
                because: $message,
                name: 'requestsAreInjected.parameters',
                mayMatchNothing: true,
            ),
            new ForbiddenCode('formRequests', message: $message, classes: [FormRequest::class], in: [$this->layer]),
        ];
    }
}
