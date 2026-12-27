<?php

namespace Acme\Fixture\Actions\Fixtures {
    use Acme\Fixture\Values\CredentialValue;
    use Acme\Fixture\Values\EmailAddressValue;
    use SensitiveParameterValue;

    class RevealingAction
    {
        public function __invoke(CredentialValue $Credential, ?EmailAddressValue $EmailAddress, SensitiveParameterValue $SensitiveParameterValue, string $method): void
        {
            $Credential->reveal(); // report
            $EmailAddress?->reveal(); // report
            $Credential->reveal(...); // report
            $Credential->$method(); // report
            $SensitiveParameterValue->getValue(); // report
            $EmailAddress?->equals($EmailAddress);
        }
    }
}

namespace Acme\Fixture\Http\Controllers\Fixtures {
    use Acme\Fixture\Values\CredentialValue;
    use Acme\Fixture\Values\EmailAddressValue;

    class RevealingController
    {
        public function __invoke(CredentialValue $Credential, EmailAddressValue $EmailAddress): string
        {
            $Credential->reveal(); // report

            return $EmailAddress->reveal();
        }
    }
}

namespace Acme\Fixture\Storage\DB\Pgsql\Write\Fixtures {
    use Acme\Fixture\Values\EmailAddressValue;
    use Acme\Fixture\Values\RefreshTokenValue;

    class RevealingQuery
    {
        public function __invoke(RefreshTokenValue $RefreshToken, EmailAddressValue $EmailAddress): string
        {
            $RefreshToken->reveal(); // report

            return $EmailAddress->reveal();
        }
    }
}

namespace Acme\Fixture\Integrations\Mail\Write\Fixtures {
    use Acme\Fixture\Values\RefreshTokenValue;

    class SendingCall
    {
        public function __invoke(RefreshTokenValue $RefreshToken): string
        {
            return $RefreshToken->reveal();
        }

        public function unnamed(): object
        {
            return new class
            {
                public function sends(RefreshTokenValue $RefreshToken): string
                {
                    return $RefreshToken->reveal();
                }
            };
        }
    }

    function sends(RefreshTokenValue $RefreshToken): string
    {
        return $RefreshToken->reveal();
    }
}

namespace Acme\Fixture\Integrations\Mail\Fixtures {
    use Acme\Fixture\Values\RefreshTokenValue;

    trait WrittenWhereItIsSent
    {
        public function sends(RefreshTokenValue $RefreshToken): string
        {
            return $RefreshToken->reveal();
        }
    }

    class UsesTraitFromElsewhere
    {
        use \Acme\Fixture\Traits\Fixtures\WrittenElsewhere;
    }
}

namespace Acme\Fixture\Traits\Fixtures {
    use Acme\Fixture\Values\RefreshTokenValue;

    trait WrittenElsewhere
    {
        public function opens(RefreshTokenValue $RefreshToken): string
        {
            return $RefreshToken->reveal();
        }
    }

    trait UsedWhereItIsNotSent
    {
        public function leaks(RefreshTokenValue $RefreshToken): string
        {
            return $RefreshToken->reveal(); // report
        }
    }
}

namespace Acme\Fixture\Actions\Fixtures {
    class UsingAction
    {
        use \Acme\Fixture\Integrations\Mail\Fixtures\WrittenWhereItIsSent;
        use \Acme\Fixture\Traits\Fixtures\UsedWhereItIsNotSent;
    }
}
