<?php

namespace Acme\Fixture\Http\Props\Fixtures {
    final readonly class UntypedProps
    {
        /** @return array<string, string> */
        public function toArray(): array
        {
            return [];
        }
    }
}

namespace Acme\Fixture\Http\Controllers {

    use Acme\Fixture\Http\Props\Fixtures\UntypedProps;
    use Acme\Fixture\Http\Props\OrderProps;
    use Acme\Fixture\Http\Responses\OrderResponse;
    use Inertia\Inertia;
    use Inertia\ResponseFactory;

    // A closure, as a declared function would be part of the namespace for any arch test run after this is loaded.
    $answer = function (array $body, OrderProps $OrderProps, UntypedProps $UntypedProps, OrderResponse $OrderResponse, object $FooProps, ResponseFactory $ResponseFactory): void {
        Inertia::render('page');
        Inertia::render('page', $OrderProps);
        Inertia::render('page', $OrderProps->toArray());
        Inertia::render('page', OrderProps::from([])->toArray());
        Inertia::render(props: $OrderProps->toArray(), component: 'page');
        inertia('page', $OrderProps->toArray());
        Inertia::render('page', ['a' => 1]); // report
        Inertia::render('page', $body); // report
        Inertia::render('page', $UntypedProps->toArray()); // report
        Inertia::render('page', $OrderResponse->toArray()); // report
        Inertia::render('page', $FooProps); // report
        Inertia::render('page', $OrderProps->id); // report
        Inertia::render(props: $body, component: 'page'); // report
        inertia('page', ['a' => 1]); // report
        inertia()->render('page', $body); // report
        $ResponseFactory->render('page', $body); // report
    };
}
