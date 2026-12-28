<?php

use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenComment;

return new ForbiddenComment('/\bFIXME\b/', instead: 'Open an issue.', name: 'fixme');
