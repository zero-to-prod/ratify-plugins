<?php

namespace Zerotoprod\RatifyPlugins\AdapterOutsideAction;

use BackedEnum;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Filesystem\Filesystem as FilesystemContract;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\ClassRole;
use Zerotoprod\RatifyPlugins\PhpStan\Functions;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/**
 * Only actions use what leads out of the application, and only the queries reach the database.
 *
 * What is used nowhere, as none of its places has a folder, is not reported, as there would be nowhere to move it.
 */
final readonly class AdapterOutsideAction implements Plugin
{
    /** Classes that lead out of the application, beside its own adapters. */
    private const array outside = [
        Storage::class, File::class, FilesystemContract::class, Filesystem::class, Redis::class, Event::class, EventDispatcher::class,
        Bus::class, BusDispatcher::class, Queue::class, QueueContract::class, Mail::class, Mailer::class, PendingMail::class, Notification::class,
    ];

    /** Functions that do. */
    private const array functions = [
        'event', 'dispatch', 'dispatch_sync', 'broadcast', ...Functions::io,
    ];

    /** Methods of those classes that only configure, and reach nothing. */
    private const array configuring = [Redis::class => ['enableEvents']];

    /**
     * The first four are for a project where these are other layers.
     *
     * @param  list<BackedEnum|string>  $allowedIn  where what leads out is used, as folders, namespaces or classes
     * @param  list<BackedEnum|string>  $httpAllowedIn  where HTTP and clients are used
     * @param  list<BackedEnum|string>  $queriesAllowedIn  where the database is reached
     * @param  list<BackedEnum|string>  $transactionsAllowedIn  where transactions are opened
     * @param  list<class-string>  $adapters  classes of the project that lead out, beside its clients. Other rules know them as well
     * @param  list<class-string>  $alsoOutside  more classes that lead out
     * @param  list<string>  $alsoFunctions  more functions that do
     * @param  array<class-string, list<string>>  $alsoConfiguring  more methods that only configure
     * @param  string|null  $tip  what to do instead
     */
    public function __construct(
        private array $allowedIn = ['actions'],
        private array $httpAllowedIn = ['integrations'],
        private array $queriesAllowedIn = ['models', 'databaseRead', 'databaseWrite'],
        private array $transactionsAllowedIn = ['transactions'],
        private array $adapters = [],
        private array $alsoOutside = [],
        private array $alsoFunctions = [],
        private array $alsoConfiguring = [],
        private ?string $tip = null,
    ) {}

    public function plugins(): array
    {
        return [new PhpStanRule(AdapterOutsideActionRule::class, [
            'allowedIn' => $this->allowedIn,
            'httpAllowedIn' => $this->httpAllowedIn,
            'queriesAllowedIn' => $this->queriesAllowedIn,
            'transactionsAllowedIn' => $this->transactionsAllowedIn,
            'outside' => [...self::outside, ...$this->alsoOutside],
            'functions' => [...self::functions, ...$this->alsoFunctions],
            // By class, so that more methods of one that is listed do not replace those it has.
            'configuring' => array_merge_recursive(self::configuring, $this->alsoConfiguring),
        ], in: ['app'], except: $this->queriesAllowedIn, tip: $this->tip, needs: ['calls', ...$this->allowedIn, ...$this->httpAllowedIn, ...$this->transactionsAllowedIn]), ...$this->adapters === [] ? [] : [new ClassRole('adapters', $this->adapters)]];
    }
}
