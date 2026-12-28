<?php

use Illuminate\Support\Facades\Log;
use PhpParser\Node\Expr\Exit_;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Tests\PhpStan\Foreign\ForeignLayer;

return [
    new ForbiddenCode(
        'logging',
        message: 'Tell the audit trail.',
        classes: [Log::class],
        in: [ForeignLayer::app],
        except: [ForeignLayer::integrations],
        identifier: 'noLogging',
    ),
    new ForbiddenCode('exit', message: 'Throw instead.', nodes: [Exit_::class]),
    new ForbiddenCode('fixme', message: 'Open an issue.', comments: '/\bFIXME\b/'),
    // The recipe for configuration.
    new ForbiddenCall('config', calls: ['config'], message: 'Inject it.', except: ['Acme\Shop\Boot']),
];
