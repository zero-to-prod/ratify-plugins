<?php

use Illuminate\Http\JsonResponse;

// A file with no namespace outside routes/, as in config/, answers nothing. A body of JSON is one wherever it is built.
return [
    'a' => 1,
    'b' => fn (array $body) => response($body),
    'c' => fn (array $body) => response()->json($body), // report
    'd' => fn (array $body) => new JsonResponse($body), // report
];
