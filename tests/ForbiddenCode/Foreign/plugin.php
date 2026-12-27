<?php

use Illuminate\Support\Facades\Log;
use PhpParser\Node\Expr\Exit_;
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
    new ForbiddenCode('config', message: 'Inject it.', functions: ['config'], services: ['config'], except: ['Acme\Shop\Boot']),
];
