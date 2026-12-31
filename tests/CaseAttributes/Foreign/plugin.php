<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\CaseAttributes\CaseAttributes;

return new CaseAttributes(
    attributes: ['Acme\\Shop\\Domain\\UseCases\\RequiredCase'],
    name: 'caseAttributes',
    in: [ForeignLayer::actions],
    unless: ['Acme\\Shop\\Domain\\UseCases\\ExemptEnum'],
);
