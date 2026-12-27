<?php

// The project's own classes, which the vendor folder it borrows does not load.
spl_autoload_register(function (string $class): void {
    $file = __DIR__.'/src/'.str_replace('\\', '/', substr($class, strlen('Acme\Shop\\'))).'.php';

    if (str_starts_with($class, 'Acme\Shop\\') && is_file($file)) {
        require $file;
    }
});
