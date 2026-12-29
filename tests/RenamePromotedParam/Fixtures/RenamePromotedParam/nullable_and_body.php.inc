<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(private ?AssetsApi $api, private string $name)
    {
        $this->api->boot($this->name);
    }
}

?>
-----
<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(private ?AssetsApi $AssetsApi, private string $name)
    {
        $this->AssetsApi->boot($this->name);
    }
}

?>
