<?php

namespace Acme\Fixture\Database\Factories;

use Acme\Fixture\Models\User;
use Acme\Fixture\Sources\Pgsql\Users;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [Users::name->value => 'Ada'];
    }
}
