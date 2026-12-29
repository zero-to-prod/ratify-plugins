<?php

$handle = function (Middleware $middleware): void {
    $middleware->append();
};

$check = fn (Request $request): bool => $request->ok();

?>
-----
<?php

$handle = function (Middleware $Middleware): void {
    $Middleware->append();
};

$check = fn (Request $Request): bool => $Request->ok();

?>
