<?php

namespace Acme\Fixture {
    use Acme\Fixture\Models\User;

    class ModelPRootEdge
    {
        public function takes(User $User): void {} // report
    }

    function modelPRootEdge(User $User): void {} // report
}

namespace Acme\Fixture\Casts\ModelPEdges {
    use Acme\Fixture\Models\User;

    class EdgeCast
    {
        public function takes(User $User): void {}
    }
}
