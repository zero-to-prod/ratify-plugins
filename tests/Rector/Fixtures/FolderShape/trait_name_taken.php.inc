<?php

namespace Acme\Fixture\Http\Headers;

use Vendor\Other\DataModel;

class ClashingHeader
{
    public const string ifMatch = 'if-match';

    public ?DataModel $ifMatch;
}

?>
-----
<?php

namespace Acme\Fixture\Http\Headers;

use Vendor\Other\DataModel;

final readonly class ClashingHeader
{
    use \Acme\Fixture\Traits\DataModel;
    public const string ifMatch = 'if-match';

    public ?DataModel $ifMatch;
}

?>
