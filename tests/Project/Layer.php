<?php

namespace Tests\Project;

/**
 * The folders of this project, for its architecture.php. The rules know a folder by the name of its case, which is that of any project that
 * is laid out as Laravel's are. A case without a folder is refused.
 */
enum Layer: string
{
    case app = 'Acme\Fixture';
    case actions = 'Acme\Fixture\Actions';
    case casts = 'Acme\Fixture\Casts';
    case controllers = 'Acme\Fixture\Http\Controllers';
    case enums = 'Acme\Fixture\Enums';
    case headers = 'Acme\Fixture\Http\Headers';
    case props = 'Acme\Fixture\Http\Props';
    case requests = 'Acme\Fixture\Http\Requests';
    case responses = 'Acme\Fixture\Http\Responses';
    case integrations = 'Acme\Fixture\Integrations';
    case callsRead = 'Acme\Fixture\Integrations\<System>\Read';
    case callsWrite = 'Acme\Fixture\Integrations\<System>\Write';
    case mappers = 'Acme\Fixture\Mappers';
    case models = 'Acme\Fixture\Models';
    case routes = 'Acme\Fixture\Routes';
    case rules = 'Acme\Fixture\Rules';
    case cacheRead = 'Acme\Fixture\Storage\Cache\Read';
    case cacheWrite = 'Acme\Fixture\Storage\Cache\Write';
    case database = 'Acme\Fixture\Storage\DB';
    case databaseModels = 'Acme\Fixture\Storage\DB\<Connection>\Models';
    case databaseRead = 'Acme\Fixture\Storage\DB\<Connection>\Read';
    case databaseWrite = 'Acme\Fixture\Storage\DB\<Connection>\Write';
    case transactions = 'Acme\Fixture\Storage\DB\<Connection>\Transaction';
    case sessionDataModels = 'Acme\Fixture\Storage\Session\DataModels';
    case sessionRead = 'Acme\Fixture\Storage\Session\Read';
    case sessionWrite = 'Acme\Fixture\Storage\Session\Write';
    case traits = 'Acme\Fixture\Traits';
    case values = 'Acme\Fixture\Values';
}
