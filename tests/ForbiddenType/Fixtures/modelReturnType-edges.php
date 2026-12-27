<?php

namespace Acme\Fixture {
    use Acme\Fixture\Models\User;

    class ModelRRootEdge
    {
        public function returns(): ?User // report
        {
            return null;
        }
    }
}

namespace Acme\Fixture\Storage\DB\Pgsql\Read\ModelREdges {
    use Acme\Fixture\Models\User;

    class EdgeQuery
    {
        public function __invoke(): object
        {
            return new class
            {
                public function returns(): ?User
                {
                    return null;
                }
            };
        }
    }
}
