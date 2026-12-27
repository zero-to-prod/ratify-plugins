<?php

use Illuminate\Database\Eloquent\Model;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Tests\PhpStan\Foreign\ForeignLayer;

return [
    new ForbiddenType('price', types: ['int', 'float'], message: 'Take money.', names: '/price$/i', in: [ForeignLayer::app], except: [ForeignLayer::values]),
    new ForbiddenType('modelParameter', types: [Model::class], message: 'Take its key.', targets: ['parameter'], in: [ForeignLayer::app], except: ['Acme\Shop\Domain\Observers']),
    new ForbiddenType('modelReturnType', types: [Model::class], message: 'Return its record.', targets: ['return'], in: [ForeignLayer::app], except: ['Acme\Shop\Persistence\Exports']),
];
