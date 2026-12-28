<?php

use Acme\Shop\Support\Printer;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\Calls;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\Laravel\Calls as Laravel;
use Zerotoprod\RatifyPlugins\Laravel\LoadedRelation\LoadedRelation;

// The recipe for what leads outside, with the plugin that it takes. Its tables do not reach the database by themselves, and a folder that is no layer does.
$queries = [ForeignLayer::databaseRead, ForeignLayer::databaseWrite, 'Acme\Shop\Persistence\Exports'];
$in = [ForeignLayer::app];

return [
    new ForbiddenCall('query', calls: Laravel::database, message: 'Ask a query.', in: $in, except: $queries),
    new ForbiddenCall('transaction', calls: ['Illuminate\Database\ConnectionInterface' => ['transaction']], message: 'Use a transaction class.', in: $in, except: [ForeignLayer::transactions, ...$queries]),
    new ForbiddenCall('http', calls: [...Laravel::http, 'Acme\Shop\Gateways\<Region>\<System>\<System>Gateway' => ['*', '__construct']], message: 'Send a call.', in: $in, except: [ForeignLayer::integrations]),
    new ForbiddenCall('outside', calls: [
        ...Calls::files, ...Calls::processes, 'readline',
        ...Laravel::filesystem, ...Laravel::queue, ...Laravel::redis, ...Laravel::mail, ...Laravel::events,
        Printer::class => ['*', '!choose'],
    ], message: 'Do it in an action.', in: $in, except: [ForeignLayer::actions, ...$queries]),
    new LoadedRelation(in: $in, except: $queries),
];
