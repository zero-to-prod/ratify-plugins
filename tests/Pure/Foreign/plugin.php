<?php

use Acme\Shop\Support\Clock;
use Acme\Shop\Support\Record;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\Ratify\Selectors\AnyOf;
use Zerotoprod\Ratify\Selectors\Extending;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\RatifyPlugins\Laravel\Calls as Laravel;
use Zerotoprod\RatifyPlugins\Pure\Pure;

return new Pure(
    of: new AnyOf(new Extending(Record::class), new Named(Record::class), new In(ForeignLayer::values, ForeignLayer::validators)),
    pure: [...Pure::pure, ...Laravel::pure, Clock::class],
    // Merged, as both have methods of any class.
    impure: array_merge_recursive(Pure::impure, ['gethostname', '*' => ['print']]),
    except: [Record::class],
);
