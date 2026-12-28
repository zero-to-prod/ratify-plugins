<?php

use Illuminate\Support\Facades\Log;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenClass\ForbiddenClass;

return [
    new ForbiddenClass(
        [Log::class],
        instead: 'Tell the audit trail.',
        name: 'logging',
        in: [ForeignLayer::app],
        except: [ForeignLayer::integrations],
        identifier: 'noLogging',
    ),
];
