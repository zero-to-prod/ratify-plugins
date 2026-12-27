<?php

namespace Acme\Fixture\Integrations\Mail\Read\Fixtures {
    use Acme\Fixture\Integrations\Mail\DataModels\MessageModel;
    use Acme\Fixture\Integrations\Mail\MailClient;
    use Acme\Fixture\Values\MessageIdValue;
    use Illuminate\Http\Client\Response;
    use Illuminate\Support\Facades\Http;
    use Psr\Http\Message\StreamInterface;

    class GoodCall
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token, MessageIdValue $MessageId): ?MessageModel
        {
            $response = $this->MailClient->read($token, MailClient::messageUrl($MessageId));

            return $response === null ? null : MessageModel::from((array) $response->json());
        }
    }

    class ListCall
    {
        public function __construct(private MailClient $MailClient) {}

        /** @return array<int, MessageModel> */
        public function __invoke(string $token): array
        {
            return array_map(MessageModel::from(...), (array) $this->MailClient->read($token, MailClient::api)?->json());
        }
    }

    class StreamCall
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): ?StreamInterface
        {
            return $this->MailClient->read($token, MailClient::api, true)?->toPsrResponse()->getBody();
        }
    }

    class ResponseCall
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): ?Response // report
        {
            return $this->MailClient->read($token, MailClient::api);
        }
    }

    class ClientArgumentCall
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(MailClient $other): bool // report
        {
            return $this->MailClient->revoke('token')->successful();
        }
    }

    class TwoRequestCall // report
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): bool
        {
            $this->MailClient->revoke($token);

            return $this->MailClient->revoke($token)->successful();
        }
    }

    class SilentCall // report
    {
        public function __invoke(string $token): string
        {
            return $token;
        }
    }

    class LoopCall
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): bool
        {
            do { // report
                $response = $this->MailClient->revoke($token);
            } while ($response->failed());

            return true;
        }
    }

    class HelperCall // report
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): bool
        {
            return $this->send($token);
        }

        private function send(string $token): bool
        {
            return $this->MailClient->revoke($token)->successful();
        }
    }

    class HttpCall // report
    {
        public function __invoke(string $token): bool
        {
            return Http::withToken($token)->get('url')->successful(); // report
        }
    }

    class ConstructorCall // report
    {
        public function __construct(private MailClient $MailClient) // report
        {
            $this->MailClient->revoke('token');
        }

        public function __invoke(string $token): bool
        {
            return true;
        }
    }

    class ParameterCall
    {
        public function __construct(private MailClient $MailClient) // report
        {
            $MailClient->revoke('token');
        }

        public function __invoke(string $token): bool
        {
            return $this->MailClient->revoke($token)->successful();
        }
    }

    class OwnClientCall
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): bool
        {
            (new MailClient)->revoke($token); // report
            \Http::get('url'); // report

            return $this->MailClient->revoke($token)->successful();
        }
    }
}

namespace Acme\Fixture\Integrations\Mail\Write\Fixtures {
    use Acme\Fixture\Integrations\Mail\MailClient;
    use Acme\Fixture\Integrations\Mail\Write\RevokeTokenCall;
    use Acme\Fixture\Storage\DB\Pgsql\Write\CancelOrderQuery;

    class NestedCall
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): bool
        {
            new RevokeTokenCall(new MailClient); // report

            return $this->MailClient->revoke($token)->successful();
        }
    }

    class DependentCall // report
    {
        public function __construct(private CancelOrderQuery $CancelOrderQuery) {}

        public function __invoke(int $userId): bool
        {
            return $this->CancelOrderQuery->__invoke($userId);
        }
    }
}

namespace Acme\Fixture\Integrations\Other {
    use Illuminate\Http\Client\Response;

    final readonly class OtherClient
    {
        public function send(string $token): ?Response
        {
            return null;
        }
    }
}

namespace Acme\Fixture\Integrations\Other\Read\Fixtures {
    use Acme\Fixture\Integrations\Mail\MailClient;
    use Acme\Fixture\Integrations\Other\OtherClient;

    class OwnClientCall
    {
        public function __construct(private OtherClient $OtherClient) {}

        public function __invoke(string $token): bool
        {
            return $this->OtherClient->send($token) !== null;
        }
    }

    class BorrowedClientCall // report
    {
        public function __construct(private MailClient $MailClient) {}

        public function __invoke(string $token): bool
        {
            return $this->MailClient->revoke($token)->successful();
        }
    }
}
