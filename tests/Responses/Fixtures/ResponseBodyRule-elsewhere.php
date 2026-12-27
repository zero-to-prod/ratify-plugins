<?php

// A file with no namespace outside routes/, as in config/, answers nothing.
return [
    'a' => 1,
    'b' => fn (array $body) => response()->json($body),
];
