<?php

declare(strict_types=1);

use Zerotoprod\Ratify\Architecture;

/*
 * Writes the files of the tools that cannot read architecture.php, such as pint.json. `composer fix` runs it.
 */
require __DIR__.'/vendor/autoload.php';

foreach (Architecture::load(__DIR__.'/architecture.php')->files() as $path => $contents) {
    $file = __DIR__."/$path";

    if (is_file($file) && file_get_contents($file) === $contents) {
        continue;
    }

    if (file_put_contents($file, $contents) === false) {
        fwrite(STDERR, "$path cannot be written.\n");
        exit(1);
    }

    echo "Wrote $path.\n";
}
