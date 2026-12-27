<?php

namespace Acme\Fixture\Fixtures\ColumnFix;

use Acme\Fixture\Models\Order;
use Acme\Fixture\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

function queries(User $User, Model $Model, string $id): void
{
    User::query()->where('email', $id);
    User::where('name', 'email');
    Order::query()->orderByDesc('revision')->pluck('note');
    $User->update(['name' => $id]);
    User::factory()->createOne(['password' => $id]);
    $Model->getAttribute('email');
    DB::table('users')->where('email', $id);
    User::query()->where('users.email', $id);
    User::query()->get(['name as author', 'users.'.'name']);
    User::query()->where('note', $id);
    User::query()->join('orders', 'user_id', '=', 'id');
    $User->hasMany(Order::class, 'id', 'id');
}
