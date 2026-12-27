<?php

namespace Acme\Fixture\Integrations\Mail;

use Acme\Fixture\Values\CredentialValue;
use Acme\Fixture\Values\MessageIdValue;
use Acme\Fixture\Values\RefreshTokenValue;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** The client of the calls beside it. */
final readonly class MailClient
{
    public const string api = 'https://mail.example.com';

    public const string readScope = 'mail.read';

    public static function messageUrl(MessageIdValue $MessageId): string
    {
        return self::api."/messages/$MessageId->id";
    }

    /** @return list<string> */
    public function send(string $method): array
    {
        return [$method];
    }

    /** @return Response|null null when there is nothing there */
    public function read(CredentialValue $Credential, string $url, bool $stream = false): ?Response
    {
        $Response = Http::withToken($Credential->reveal())->withOptions(['stream' => $stream])->get($url);

        return $Response->notFound() ? null : $Response;
    }

    public function delete(CredentialValue $Credential, string $url): Response
    {
        return Http::withToken($Credential->reveal())->delete($url);
    }

    public function revoke(RefreshTokenValue $RefreshToken): Response
    {
        return Http::post(self::api.'/revoke', ['token' => $RefreshToken->reveal()]);
    }
}
