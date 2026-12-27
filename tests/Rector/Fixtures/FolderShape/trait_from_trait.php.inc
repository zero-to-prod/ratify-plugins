<?php

namespace Acme\Fixture\Http\Headers;

use Tests\Rector\Source\WrapsDataModel;

// then: new WrappedHeader()
class WrappedHeader
{
    use WrapsDataModel;
}

?>
-----
<?php

namespace Acme\Fixture\Http\Headers;

use Tests\Rector\Source\WrapsDataModel;

// then: new WrappedHeader()
final readonly class WrappedHeader
{
    use WrapsDataModel;
}

?>
