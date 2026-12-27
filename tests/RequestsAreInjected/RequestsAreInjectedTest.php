<?php

use Illuminate\Container\Attributes\Give;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Expectations\HaveParameterAttributes;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Selectors\AllOf;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\OfKind;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCallRule;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCodeRule;
use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstructionRule;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\RequestsAreInjected\RequestsAreInjected;

it('gives one message to what builds a request and to what validates one', function () {
    $Ratify = broughtBy([new PestArch, new PhpStan(9, ['src']), new Rector(['src']), new RequestsAreInjected(requests: 'Acme\Planted\Requests', controllers: 'Acme\Planted\Controllers', attribute: Give::class)]);
    $options = array_column(array_map(fn (PhpStanRule $PhpStanRule): array => [$PhpStanRule->key(), $PhpStanRule->settings()], $Ratify->all(PhpStanRule::class)), 1, 0);
    $message = 'Take #[Give] <Name>Request $<Name>Request as a controller parameter.';

    expect($options)->toHaveCount(4)
        ->toHaveKey(ModelConstructionRule::class.':requestModel')
        ->toHaveKey(ForbiddenCallRule::class.':requestInput')
        ->toHaveKey(ForbiddenCodeRule::class.':formRequests')
        ->and($options[ModelConstructionRule::class.':requestModel'])->toMatchArray(['layer' => 'Acme\Planted\Requests', 'message' => $message, 'except' => [Give::class]])
        ->and($options[ForbiddenCallRule::class.':requestModel'])->toMatchArray(['message' => $message, 'except' => [Give::class]]);
});

it('has a request injected into the controllers', function () {
    $Ratify = broughtBy([new PestArch, new PhpStan(9, ['src']), new Rector(['src']), new RequestsAreInjected(requests: 'Acme\Planted\Requests', controllers: 'Acme\Planted\Controllers', attribute: Give::class)]);

    $Rule = $Ratify->all(EveryClass::class)[0];

    expect($Rule->name)->toBe('requestsAreInjected.parameters')
        ->and(json_encode($Rule->Select))->toBe(json_encode(new AllOf(new In('Acme\Planted\Controllers'), new OfKind(Kind::Class_))))
        ->and($Rule->must)->toEqual([new HaveParameterAttributes(['Acme\Planted\Requests' => Give::class])]);
});

it('refuses a FormRequest in the layer it is given', function (RequestsAreInjected $RequestsAreInjected, string $layer) {
    $Ratify = broughtBy([new PestArch, new PhpStan(9, ['src']), new Rector(['src']), $RequestsAreInjected]);
    $PhpStanRule = array_find($Ratify->all(PhpStanRule::class), fn (PhpStanRule $PhpStanRule): bool => $PhpStanRule->key() === ForbiddenCodeRule::class.':formRequests');

    expect($PhpStanRule?->in)->toBe([$layer]);
})->with([
    'app, unless it says otherwise' => [fn (): RequestsAreInjected => new RequestsAreInjected(requests: 'Acme\Planted\Requests', controllers: 'Acme\Planted\Controllers', attribute: Give::class), 'app'],
    'another' => [fn (): RequestsAreInjected => new RequestsAreInjected(requests: 'Acme\Planted\Requests', controllers: 'Acme\Planted\Controllers', attribute: Give::class, layer: 'Acme\Planted'), 'Acme\Planted'],
]);
