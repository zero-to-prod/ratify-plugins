<?php

use PhpToken;
use Zerotoprod\RatifyPlugins\PhpStan\TokenCache;

it('reuses the tokens of a file until its contents change', function () {
    $file = tempnam(sys_get_temp_dir(), 'tokens-');
    if ($file === false) {
        throw new RuntimeException('Cannot make a file.');
    }

    try {
        file_put_contents($file, '<?php // one');
        $Cache = new TokenCache;

        expect($Cache->tokens($file))->toContainOnlyInstancesOf(PhpToken::class)
            ->and(array_map(fn (PhpToken $Token): string => $Token->text, $Cache->tokens($file)))->toContain('// one');

        file_put_contents($file, '<?php // two');

        expect(array_map(fn (PhpToken $Token): string => $Token->text, $Cache->tokens($file)))->toContain('// two');
    } finally {
        unlink($file);
    }
});

it('keeps a bounded number of files', function () {
    $Cache = new TokenCache;
    $files = [];

    try {
        for ($index = 0; $index < 33; $index++) {
            $file = tempnam(sys_get_temp_dir(), 'tokens-');
            if ($file === false) {
                throw new RuntimeException('Cannot make a file.');
            }

            $files[] = $file;
            file_put_contents($file, "<?php // $index");
            $Cache->tokens($file);
        }

        expect(array_map(fn (PhpToken $Token): string => $Token->text, $Cache->tokens($files[32])))->toContain('// 32');
    } finally {
        array_map(unlink(...), $files);
    }
});
