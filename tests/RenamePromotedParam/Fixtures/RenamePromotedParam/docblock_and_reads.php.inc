<?php

namespace Acme\Services;

final class SomeService
{
    /**
     * @param  Store  $store  the store
     */
    public function __construct(private Store $store) {}

    public function handle(): void
    {
        $this->store->save();
    }
}

?>
-----
<?php

namespace Acme\Services;

final class SomeService
{
    /**
     * @param  Store  $Store  the store
     */
    public function __construct(private Store $Store) {}

    public function handle(): void
    {
        $this->Store->save();
    }
}

?>
