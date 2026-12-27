<?php

namespace Acme\Fixture {
    use Acme\Fixture\Models\User;

    class AdapterRootEdge
    {
        public function uses(User $User): void
        {
            $User->save(); // report
        }
    }
}

namespace Acme\Fixture\Http\Controllers\AdapterEdges {
    use Acme\Fixture\Models\User;
    use Illuminate\Foundation\Bus\Dispatchable;

    class SendJob
    {
        use Dispatchable;

        public static function dispatcher(): void {}
    }

    class EdgeController
    {
        public function uses(): object
        {
            SendJob::dispatchIf(true); // report
            SendJob::dispatcher();
            readfile('a'); // report
            readfile(...); // report
            file_exists('a'); // report
            SendJob::DISPATCH(...); // report

            return new class
            {
                public function saves(User $User): void
                {
                    $User->save(); // report
                }
            };
        }
    }
}

namespace Acme\Fixture\Storage\DB\Pgsql\Write\AdapterEdges {
    use Acme\Fixture\Models\User;

    class EdgeQuery
    {
        public function __invoke(): object
        {
            // Without a name, it belongs where it is written.
            return new class
            {
                public function saves(User $User): void
                {
                    $User->save();
                }
            };
        }
    }
}
