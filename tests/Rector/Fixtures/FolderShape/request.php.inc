<?php

namespace Acme\Fixture\Http\Requests;

use Acme\Fixture\Http\Casts\RequestCast;
use Acme\Fixture\Traits\IsRequest;
use Zerotoprod\DataModel\Describe;

/** A request. */
class ShapelessRequest
{
    use IsRequest;

    #[Describe(['cast' => [RequestCast::class, 'text']])]
    public string $name;

    public const string leave = 'leave';

    #[Describe(['cast' => [RequestCast::class, 'boolean']])]
    public bool $leave;
}

?>
-----
<?php

namespace Acme\Fixture\Http\Requests;

use Acme\Fixture\Traits\DataModel;
use Acme\Fixture\Http\Casts\RequestCast;
use Acme\Fixture\Traits\IsRequest;
use Zerotoprod\DataModel\Describe;

/** A request. */
final readonly class ShapelessRequest
{
    use DataModel;
    use IsRequest;

    #[Describe(['cast' => [RequestCast::class, 'text']])]
    public string $name;

    public const string leave = 'leave';

    #[Describe(['cast' => [RequestCast::class, 'boolean']])]
    public bool $leave;
}

?>
