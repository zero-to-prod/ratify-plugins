<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(private Store $cache, private Store $Store, private string $name, private int $count) {}
}

?>
-----
<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(private Store $cache, private Store $Store, private string $name, private int $count) {}
}

?>
