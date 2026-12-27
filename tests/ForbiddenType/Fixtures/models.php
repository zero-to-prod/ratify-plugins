<?php

namespace Acme\Fixture\Actions\ModelPFixtures {

    use Acme\Fixture\Models\Order;
    use Acme\Fixture\Models\User;
    use Acme\Fixture\Storage\DB\Pgsql\Models\UserModel;

    class LeakAction
    {
        public function __construct(private ?User $User = null) {} // report

        public function takes(User $User): void {} // report

        public function takesNullable(?Order $Order): void {} // report

        public function takesEither(string|User $user): void {} // report

        public function returns(): ?User // report
        {
            return $this->User;
        }

        public function closes(): void
        {
            array_map(fn (Order $Order): int => 1, []); // report
            array_map(function (): User { // report
                return new User;
            }, []);
        }

        public function __invoke(UserModel $UserModel, int $id): UserModel
        {
            return $UserModel;
        }
    }
}

namespace Acme\Fixture\Storage\DB\Pgsql\Read\ModelPFixtures {
    use Acme\Fixture\Models\User;

    class FindQuery
    {
        public function __invoke(): ?User
        {
            return null;
        }
    }
}
