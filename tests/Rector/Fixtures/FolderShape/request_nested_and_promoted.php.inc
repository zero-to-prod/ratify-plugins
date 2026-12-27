<?php

namespace Acme\Fixture\Http\Requests\Nested;

class PromotedRequest
{
    public function __construct(public string $name)
    {
    }
}

?>
-----
<?php

namespace Acme\Fixture\Http\Requests\Nested;

use Acme\Fixture\Traits\DataModel;

final readonly class PromotedRequest
{
    use DataModel;
    public function __construct(public string $name)
    {
    }
}

?>
