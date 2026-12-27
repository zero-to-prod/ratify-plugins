<?php

namespace Acme\Fixture\Http\Headers;

// then: new DataModel()
class DataModel
{
    public string $name;
}

?>
-----
<?php

namespace Acme\Fixture\Http\Headers;

// then: new DataModel()
final readonly class DataModel
{
    use \Acme\Fixture\Traits\DataModel;
    public string $name;
}

?>
