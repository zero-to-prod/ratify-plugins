<?php

return [ // report
    fn (array $body) => response()->json($body), // Reported by TypedArgumentRule.
    fn () => response(['a' => 1]), // report
    fn (Acme\Fixture\Http\Responses\OrderResponse $OrderResponse) => response()->json($OrderResponse),
];
