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
    new AnyOf(new Extending(Record::class), new Named(Record::class), new In(ForeignLayer::values, ForeignLayer::validators)),
    except: [Record::class],
    mayUse: [...Pure::pure, ...Laravel::pure, Clock::class],
    // Merged, as both have methods of any class.
    mustNotUse: array_merge_recursive(Pure::impure, ['gethostname', '*' => ['print']]),
);
