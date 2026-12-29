<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(public ArrayObject $calls, protected Store $store) {}
}

?>
-----
<?php

namespace Acme\Services;

final class SomeService
{
    public function __construct(public ArrayObject $calls, protected Store $Store) {}
}

?>
