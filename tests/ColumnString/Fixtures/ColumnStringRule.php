<?php

namespace Acme\Fixture\Models\Fixtures {
    use Acme\Fixture\Sources\Pgsql\Orders;
    use Illuminate\Database\Eloquent\Attributes\Fillable;
    use Illuminate\Database\Eloquent\Factories\Factory;
    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Support\Facades\Hash;

    #[Fillable(['note'])] // report
    class LiteralModel extends Model
    {
        protected $table = 'orders';

        protected $primaryKey = 'id'; // report

        protected $keyType = 'string';

        /** @return array<string, string> */
        protected function casts(): array
        {
            return [
                'revision' => 'integer', // report
                Orders::note->value => 'string',
            ];
        }
    }

    #[Fillable([Orders::note->value])]
    class EnumModel extends Model
    {
        protected $primaryKey = Orders::id->value;
    }

    /** @extends Factory<EnumModel> */
    class LiteralFactory extends Factory
    {
        public function definition(): array
        {
            return [
                'email' => Hash::make('password'), // report
                Orders::note->value => 'https://example.com',
            ];
        }
    }
}

namespace Acme\Fixture\Fixtures {

    use Acme\Fixture\Models\Order;
    use Acme\Fixture\Models\User;
    use Acme\Fixture\Sources\Pgsql\Orders;
    use Acme\Fixture\Sources\Pgsql\Users;

    /** @param  \Illuminate\Database\Eloquent\Relations\HasMany<Order, User>  $HasMany */
    function queries(string $id, bool $isNote, Order|User $either, \Illuminate\Database\Eloquent\Relations\HasMany $HasMany): void
    {
        Order::query()->where('note', $id); // report
        Order::where('id', $id); // report
        Order::query()->where($isNote ? 'note' : 'id', $id); // report
        $either->where('id', $id); // report
        $HasMany->where('note', $id); // report
        Order::query()->orderByDesc('revision'); // report
        Order::query()->get()->makeVisible(['note']); // report
        Order::query()->create(['note' => $id]); // report
        User::query()->leftJoin('users', 'users.id', '=', 'b'); // report
        User::query()->get(['users.name as author_name']); // report
        User::query()->get(['users.'.'name']); // report
        User::factory()->createOne(['password' => $id]); // report
        User::factory()->state(fn (): array => ['email' => $id]); // report
        new User(['name' => $id]); // report

        Order::query()->where(Orders::note->value, $id);
        Order::query()->create([Orders::note->value => 'note']);
        User::query()->leftJoin('users', 'users.'.Users::id->value, '=', 'a');
        User::query()->get(['users.*', 'users.'.Users::name->value.' as author_name']);
        collect([['note' => $id]])->pluck('note');
        response()->json(['note' => $id]);
    }
}
