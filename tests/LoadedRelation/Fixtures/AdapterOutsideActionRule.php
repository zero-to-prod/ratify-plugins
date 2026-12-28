<?php

namespace Acme\Fixture\Http\Controllers\Fixtures {

    use Acme\Fixture\Enums\SessionKey;
    use Acme\Fixture\Integrations\Mail\MailClient;
    use Acme\Fixture\Integrations\Mail\Write\DeleteMessageCall;
    use Acme\Fixture\Models\Order;
    use Acme\Fixture\Models\User;
    use Acme\Fixture\Values\MessageIdValue;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Http;
    use Illuminate\Support\Facades\Log;
    use Illuminate\Support\Facades\Redis;

    class Holder
    {
        public function __construct(public User $User) {}
    }

    class EdgeController
    {
        public function uses(Request $Request, User $User, Order $Order, DeleteMessageCall $DeleteMessageCall, MailClient $MailClient): void
        {
            $DeleteMessageCall->__invoke(new \Acme\Fixture\Values\CredentialValue('token'), new MessageIdValue('id')); // report
            $DeleteMessageCall(new \Acme\Fixture\Values\CredentialValue('token'), new MessageIdValue('id')); // report
            array_map($DeleteMessageCall->__invoke(...), []); // report
            new DeleteMessageCall($MailClient); // report
            $MailClient->revoke('token'); // report
            $User->save(); // report
            $Request->user()?->save(); // report
            Order::query()->where('note', 'a')->first(); // report
            $Order->refresh(); // report
            $Order->newQuery()->get(); // report
            (new \Illuminate\Notifications\DatabaseNotification)->notifiable; // report
            collect([new User])->each->save(); // report
            Http::withToken('t')->post('url'); // report
            event('a'); // report
            file_get_contents('a'); // report
            Redis::get('a'); // report
        }

        public function passesAlong(Request $Request, User $User, Order $Order, DeleteMessageCall $DeleteMessageCall, object $unknown, Holder $Holder, string $name): void
        {
            $this->uses($Request, $User, $Order, $DeleteMessageCall, app(MailClient::class));
            $scope = MailClient::readScope;
            $id = $Order->id.$User->email;
            $Request->session()->put(SessionKey::pendingOrder->value, $id);
            Auth::forgetUser();
            Log::warning('a');
            Redis::enableEvents();
            // Not seen, as its class is unknown.
            $unknown->save();
            $User->{$name};
            // Of a class that is no model.
            $Holder->User;
        }
    }
}

namespace Acme\Fixture\Integrations\Elsewhere {
    final class ElsewhereClient
    {
        public function send(): void {}
    }
}

namespace Acme\Fixture\Http\Controllers\ElsewhereFixtures {
    use Acme\Fixture\Integrations\Elsewhere\ElsewhereClient;

    class ElsewhereController
    {
        public function uses(ElsewhereClient $ElsewhereClient): void
        {
            $ElsewhereClient->send(); // report
        }
    }
}

namespace Acme\Fixture\Actions\Fixtures {
    use Acme\Fixture\Integrations\Mail\MailClient;
    use Acme\Fixture\Integrations\Mail\Write\DeleteMessageCall;
    use Acme\Fixture\Models\User;
    use Acme\Fixture\Values\MessageIdValue;
    use Illuminate\Database\Connection;
    use Illuminate\Support\Facades\Http;

    class SaveAction
    {
        public function __invoke(User $User, DeleteMessageCall $DeleteMessageCall, MailClient $MailClient, Connection $Connection): void
        {
            $DeleteMessageCall(new \Acme\Fixture\Values\CredentialValue('token'), new MessageIdValue('id'));
            $MailClient->revoke('token'); // report
            Http::get('url'); // report
            $Connection->transaction(fn (): null => null); // report
            $User->save(); // report
            User::query()->first(); // report
            $Connection->table('users'); // report
        }
    }
}

namespace Acme\Fixture\Storage\DB\Pgsql\Transaction\AdapterFixtures {
    use Acme\Fixture\Models\User;
    use Illuminate\Database\Connection;

    class SaveTransaction
    {
        public function __invoke(User $User, Connection $Connection): void
        {
            $Connection->transaction(fn (): null => null);
            $User->save(); // report
        }
    }
}

namespace Acme\Fixture\Storage\DB\Pgsql\Write\AdapterFixtures {
    use Acme\Fixture\Models\User;

    class SaveQuery
    {
        public function __invoke(User $User): bool
        {
            return $User->save();
        }
    }
}

namespace Acme\Fixture\Integrations\Mail\AdapterFixtures {
    use Acme\Fixture\Integrations\Mail\MailClient;
    use Acme\Fixture\Integrations\Mail\Write\DeleteMessageCall;
    use Acme\Fixture\Values\MessageIdValue;
    use Illuminate\Support\Facades\Http;

    class SharedClient
    {
        public function send(MailClient $MailClient, DeleteMessageCall $DeleteMessageCall): void
        {
            Http::withToken('t')->get('url');
            $MailClient->revoke('token');
            $DeleteMessageCall(new \Acme\Fixture\Values\CredentialValue('token'), new MessageIdValue('id')); // report
        }
    }
}
