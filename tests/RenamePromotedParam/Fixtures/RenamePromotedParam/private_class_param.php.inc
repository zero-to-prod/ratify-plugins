<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(private FusionAuthConfig $config) {}

    public function run(): void
    {
        $this->config->get();
    }
}

?>
-----
<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(private FusionAuthConfig $FusionAuthConfig) {}

    public function run(): void
    {
        $this->FusionAuthConfig->get();
    }
}

?>
