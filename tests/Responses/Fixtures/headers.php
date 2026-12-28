<?php

namespace Acme\Fixture\Http\Controllers;

use Illuminate\Http\Response;

// Headers that are written out are reported however the response is built, and any other expression passes.
$headers = function (int $status, array $a, array $b, object $Model): void {
    response('', 200, match ($status) {
        200 => $a,
        default => $b,
    });
    response('', 200, $a + $b);
    response('', 200, (array) $Model);
    response('', 200, $c = $a);
    response()->download('file', 'name', $a);
    new Response('', 200, ['a' => 'b']); // report
    response()->download('file', 'name', ['a' => 'b']); // report
    response()->file('file', ['a' => 'b']); // report
    response()->stream(fn () => 1, 200, ['a' => 'b']); // report
    response()->redirectToRoute('name', [], 302, ['a' => 'b']); // report
    redirect()->route('name', [], 302, ['a' => 'b']); // report
    to_route('name', [], 302, ['a' => 'b']); // report
    back(302, ['a' => 'b']); // report
};
