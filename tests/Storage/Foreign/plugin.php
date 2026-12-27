<?php

use Acme\Shop\State\Notebook;
use Acme\Shop\State\NoteKey;
use Acme\Shop\State\RememberedKey;
use Acme\Shop\State\VisitKey;
use Illuminate\Log\Context\Repository;
use Illuminate\Support\Facades\Context;
use Zerotoprod\RatifyPlugins\Storage\Storage;

return new Storage(
    stores: [
        'session' => ['keyEnum' => VisitKey::class, 'keysChecked' => 'queries'],
        'cache' => ['keyEnum' => RememberedKey::class, 'valuesFrom' => ['Acme\Shop\State\Remembered\Records'], 'keylessMethods' => ['flush']],
        'database' => ['readReturns' => ['int'], 'writeReturns' => ['int']],
        // One that Laravel's own know nothing of. Its layers are notesRead and notesWrite.
        'notes' => [
            'keyEnum' => NoteKey::class,
            'facades' => [Context::class],
            'classes' => [Repository::class],
            'functions' => ['context'],
            'accessors' => [Notebook::class => ['open']],
            'writers' => [Notebook::class => ['write*', '!writeNothing']],
            'readMethods' => ['has', 'get'],
            'keyedMethods' => ['has', 'get', 'add', 'pull'],
        ],
    ],
    method: 'run',
);
