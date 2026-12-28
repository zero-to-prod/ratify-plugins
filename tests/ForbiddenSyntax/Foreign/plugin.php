<?php

use PhpParser\Node\Expr\Exit_;
use Zerotoprod\RatifyPlugins\ForbiddenSyntax\ForbiddenSyntax;

return new ForbiddenSyntax([Exit_::class], instead: 'Throw instead.', name: 'exit');
