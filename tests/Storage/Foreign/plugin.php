<?php

use Acme\Shop\State\Notebook;
use Acme\Shop\State\NoteKey;
use Acme\Shop\State\RememberedKey;
use Acme\Shop\State\VisitKey;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Log\Context\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Session;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\AllowedType\AllowedType;
use Zerotoprod\RatifyPlugins\EveryArgument\BeCaseOf;
use Zerotoprod\RatifyPlugins\EveryArgument\BeFrom;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\Laravel\Calls as Laravel;
use Zerotoprod\RatifyPlugins\OneCall\OneCall;

// The recipes for stores, among them one that Laravel knows nothing of.
$database = [ForeignLayer::databaseRead, ForeignLayer::databaseWrite];
$notes = [ForeignLayer::notesRead, ForeignLayer::notesWrite];
$reached = ['context', Context::class => ['*'], Repository::class => ['*'], Notebook::class => ['open', 'write*', '!writeNothing']];
$noteKeys = ['has' => 0, 'get' => 0, 'add' => 0, 'pull' => 0];

return [
    new OneCall(Laravel::database, instead: 'Make one query.', name: 'databaseQuery', in: $database),
    new ForbiddenCall(['Illuminate\Database\Eloquent\Builder' => ['delete', 'update']], instead: 'A read changes nothing.', name: 'databaseReadWrites', in: [ForeignLayer::databaseRead]),
    new AllowedType(['int'], instead: 'Return how many rows changed.', name: 'databaseWrites', in: [ForeignLayer::databaseWrite], targets: ['return']),
    new ForbiddenCall($reached, instead: 'Ask a query.', name: 'notes', in: [ForeignLayer::app], except: $notes, identifier: 'notesOutsideStorage'),
    new OneCall($reached, instead: 'Make one call to the notes.', name: 'notesQuery', in: $notes),
    new ForbiddenCall([Context::class => ['*', '!has', '!get']], instead: 'A read changes nothing.', name: 'notesReadWrites', in: [ForeignLayer::notesRead], identifier: 'notesQuery'),
    new EveryArgument([Context::class => $noteKeys, Repository::class => $noteKeys], must: new BeCaseOf([NoteKey::class]), instead: 'Use a case of NoteKey.', name: 'notesKey', parameters: ['key'], required: true),
    new ForbiddenCall(Laravel::cache, instead: 'Ask a query.', name: 'cache', in: [ForeignLayer::app], except: ['Acme\Shop\State\Remembered\Commands'], identifier: 'cacheOutsideStorage'),
    new EveryArgument([Cache::class => ['*' => 0, '!flush'], CacheRepository::class => ['*' => 0, '!flush']], must: new BeCaseOf([RememberedKey::class]), instead: 'Use a case of RememberedKey.', name: 'cacheKey', parameters: ['key'], required: true),
    new EveryArgument([Cache::class => ['put' => 1], CacheRepository::class => ['put' => 1]], must: new BeFrom(['Acme\Shop\State\Remembered\Records']), instead: 'Store a record.', name: 'cacheValue', parameters: ['value']),
    new ForbiddenCall(Laravel::session, instead: 'Ask a query.', name: 'session', in: [ForeignLayer::app], except: [ForeignLayer::sessionRead], identifier: 'sessionOutsideStorage'),
    new EveryArgument([Session::class => ['has' => 0, 'get' => 0]], must: new BeCaseOf([VisitKey::class]), instead: 'Use a case of VisitKey.', name: 'sessionKey', in: [ForeignLayer::sessionRead], parameters: ['key'], required: true),
];
