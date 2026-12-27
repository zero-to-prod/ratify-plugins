<?php

namespace Acme\Fixture\Http\Props;

/** Props. */
class ShapelessProps
{
    public string $id;
}

?>
-----
<?php

namespace Acme\Fixture\Http\Props;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Props. */
#[TypeScript]
final readonly class ShapelessProps
{
    public string $id;
}

?>
