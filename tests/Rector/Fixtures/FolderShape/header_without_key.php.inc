<?php

namespace Acme\Fixture\Http\Headers;

use Acme\Fixture\Traits\DataModel;

readonly class KeylessHeader
{
    use DataModel;

    public ?string $ifMatch;
}

?>
-----
<?php

namespace Acme\Fixture\Http\Headers;

use Acme\Fixture\Traits\DataModel;

final readonly class KeylessHeader
{
    use DataModel;

    public ?string $ifMatch;
}

?>
