<?php

use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

it('looks at the paths that it is given, except what it skips', function () {
    $PhpStan = new PhpStan(['app', './routes/'], 5, ['app/Helpers/']);

    expect($PhpStan->looksAt('app/One.php'))->toBeTrue()
        ->and($PhpStan->looksAt('routes/web.php'))->toBeTrue()
        ->and($PhpStan->looksAt('app/Helpers/One.php'))->toBeFalse()
        ->and($PhpStan->looksAt('tests/One.php'))->toBeFalse();
});
