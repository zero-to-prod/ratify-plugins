<?php

use Illuminate\Database\Eloquent\Model;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;

return [
    new ForbiddenType(['int', 'float'], instead: 'Take money.', name: 'price', in: [ForeignLayer::app], except: [ForeignLayer::values], namesMatching: '/price$/i'),
    new ForbiddenType([Model::class], instead: 'Take its key.', name: 'modelParameter', in: [ForeignLayer::app], except: ['Acme\Shop\Domain\Observers'], targets: ['parameter']),
    new ForbiddenType([Model::class], instead: 'Return its record.', name: 'modelReturnType', in: [ForeignLayer::app], except: ['Acme\Shop\Persistence\Exports'], targets: ['return']),
];
