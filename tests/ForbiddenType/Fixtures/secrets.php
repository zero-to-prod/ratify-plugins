<?php

namespace Acme\Fixture\Actions\Fixtures {
    use Acme\Fixture\Values\CredentialValue;

    class SensitiveStrings
    {
        public string $clientSecret; // report

        public ?string $refresh_token; // report

        public ?string $nextPageToken;

        public CredentialValue $token;

        public bool $hasEmail;

        public function __construct(private string $password) {} // report

        public function run(string|int $accessToken, string $email, ?string $rewriteToken, string $name): void // report
        {
            fn (string $jwt): string => $name; // report
        }
    }
}

namespace Acme\Fixture\Http\Responses\Fixtures {
    class ShownResponse
    {
        public ?string $email;
    }
}
