<?php

namespace Tests\PhpStan\Foreign;

/**
 * The folders of this project, for its architecture.php and the `Foreign/plugin.php` of a plugin. One that only plugins plant in is kept with a
 * `.gitkeep`, as Git keeps no empty folder, and a case without one is refused.
 */
enum ForeignLayer: string
{
    case app = 'Acme\Shop';
    case actions = 'Acme\Shop\Domain\UseCases';
    case values = 'Acme\Shop\Domain\Types';
    case validators = 'Acme\Shop\Domain\Checks';
    case mappers = 'Acme\Shop\Presentation\Presenters';
    case controllers = 'Acme\Shop\Presentation\Endpoints';
    case renderers = 'Acme\Shop\Presentation\Failures';
    case requests = 'Acme\Shop\Presentation\Input';
    case headers = 'Acme\Shop\Presentation\HeaderInput';
    case props = 'Acme\Shop\Presentation\Pages';
    case responses = 'Acme\Shop\Presentation\Output';
    case routes = 'Acme\Shop\Presentation\Urls';
    case models = 'Acme\Shop\Persistence\Tables';
    case sources = 'Acme\Shop\Fields';
    case naming = 'Acme\Shop\Naming';
    case integrations = 'Acme\Shop\Gateways';
    // One segment deeper than in this project.
    case calls = 'Acme\Shop\Gateways\<Region>\<System>\Requests';
    // No folder for the connection.
    case database = 'Acme\Shop\Persistence';
    case databaseRead = 'Acme\Shop\Persistence\Queries';
    case databaseWrite = 'Acme\Shop\Persistence\Commands';
    case transactions = 'Acme\Shop\Persistence\UnitsOfWork';
    case sessionRead = 'Acme\Shop\State\Visit\Queries';
    case cacheWrite = 'Acme\Shop\State\Remembered\Commands';
    // Those of a store that Laravel's own two know nothing of.
    case notesRead = 'Acme\Shop\State\Notes\Queries';
    case notesWrite = 'Acme\Shop\State\Notes\Commands';
}
