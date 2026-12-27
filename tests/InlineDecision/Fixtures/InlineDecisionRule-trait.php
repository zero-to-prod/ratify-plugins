<?php

namespace Acme\Fixture\Traits\DecisionFixtures {
    trait DecidesForAnAction
    {
        public function decides(int $size): object
        {
            if ($size > 2) { // report
                return $this;
            }

            return $this;
        }
    }

    trait DecidesForAnother
    {
        public function decides(int $size): object
        {
            if ($size < 2) {
                return $this;
            }

            return $this;
        }
    }

    final readonly class Another
    {
        use DecidesForAnother;
    }
}

namespace Acme\Fixture\Actions\DecisionFixtures {
    use Acme\Fixture\Traits\DecisionFixtures\DecidesForAnAction;

    final readonly class UsingAction
    {
        use DecidesForAnAction;
    }
}
