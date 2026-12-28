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
use Zerotoprod\RatifyPlugins\CallArgument\BeCaseOf;
use Zerotoprod\RatifyPlugins\CallArgument\BeFrom;
use Zerotoprod\RatifyPlugins\CallArgument\CallArgument;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\Laravel\Calls as Laravel;
use Zerotoprod\RatifyPlugins\OneCall\OneCall;

// The recipes for stores, among them one that Laravel knows nothing of.
$database = [ForeignLayer::databaseRead, ForeignLayer::databaseWrite];
$notes = [ForeignLayer::notesRead, ForeignLayer::notesWrite];
$reached = ['context', Context::class => ['*'], Repository::class => ['*'], Notebook::class => ['open', 'write*', '!writeNothing']];
$noteKeys = ['has' => 0, 'get' => 0, 'add' => 0, 'pull' => 0];

return [
    new OneCall('databaseQuery', calls: Laravel::database, in: $database, message: 'Make one query.'),
    new ForbiddenCall('databaseReadWrites', calls: ['Illuminate\Database\Eloquent\Builder' => ['delete', 'update']], message: 'A read changes nothing.', in: [ForeignLayer::databaseRead]),
    new AllowedType('databaseWrites', builtIn: ['int'], classes: null, message: 'Return how many rows changed.', targets: ['return'], in: [ForeignLayer::databaseWrite]),
    new ForbiddenCall('notes', calls: $reached, message: 'Ask a query.', in: [ForeignLayer::app], except: $notes, identifier: 'notesOutsideStorage'),
    new OneCall('notesQuery', calls: $reached, in: $notes, message: 'Make one call to the notes.'),
    new ForbiddenCall('notesReadWrites', calls: [Context::class => ['*', '!has', '!get']], message: 'A read changes nothing.', in: [ForeignLayer::notesRead], identifier: 'notesQuery'),
    new CallArgument('notesKey', calls: [Context::class => $noteKeys, Repository::class => $noteKeys], must: new BeCaseOf([NoteKey::class]), message: 'Use a case of NoteKey.', parameters: ['key'], required: true),
    new ForbiddenCall('cache', calls: Laravel::cache, message: 'Ask a query.', in: [ForeignLayer::app], except: ['Acme\Shop\State\Remembered\Commands'], identifier: 'cacheOutsideStorage'),
    new CallArgument('cacheKey', calls: [Cache::class => ['*' => 0, '!flush'], CacheRepository::class => ['*' => 0, '!flush']], must: new BeCaseOf([RememberedKey::class]), message: 'Use a case of RememberedKey.', parameters: ['key'], required: true),
    new CallArgument('cacheValue', calls: [Cache::class => ['put' => 1], CacheRepository::class => ['put' => 1]], must: new BeFrom(['Acme\Shop\State\Remembered\Records']), message: 'Store a record.', parameters: ['value']),
    new ForbiddenCall('session', calls: Laravel::session, message: 'Ask a query.', in: [ForeignLayer::app], except: [ForeignLayer::sessionRead], identifier: 'sessionOutsideStorage'),
    new CallArgument('sessionKey', calls: [Session::class => ['has' => 0, 'get' => 0]], must: new BeCaseOf([VisitKey::class]), message: 'Use a case of VisitKey.', parameters: ['key'], required: true, in: [ForeignLayer::sessionRead]),
];
